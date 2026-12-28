<?php

namespace App\Services;

use App\Models\AttendanceDevice;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSyncLog;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DeviceService
{
    public function registerDevice($data)
    {
        return DB::transaction(function () use ($data) {

            $deviceCode = $data['device_code'] ?? $this->generateUniqueDeviceCode();

            $device = AttendanceDevice::create([
                'name' => $data['name'],
                'device_code' => $deviceCode,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
            ]);

            // generate PAT dengan abilities terbatas
            $token = $device->createToken(
                'device-' . $device->device_code,
                ['attendance:scan', 'attendance:sync']
            );

            activity()
                ->performedOn($device)
                ->causedBy(Auth::user())
                ->withProperties(['device_code' => $device->device_code])
                ->log('Attendance device registered');

            return [
                'device' => $device,
                'plain_text_token' => $token->plainTextToken,
            ];
        });
    }

    public function disableDevice(AttendanceDevice $device)
    {
        DB::transaction(function () use ($device) {
            $device->update(['is_active' => false]);

            $device->tokens()->delete();

            activity()
                ->performedOn($device)
                ->causedBy(Auth::user())
                ->log('Attendance device disabled');
        });
    }

    public function getSyncStudentData()
    {
        return Student::where('is_active', true)
            ->whereHas('activeBarcode')
            ->with([
                'activeBarcode',
                'currentClassPlacement.classGroup.gradeLevel',
                'currentClassPlacement.classGroup.major',
            ])
            ->get()
            ->map(function (Student $student) {
                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'full_name' => $student->full_name,
                    'barcode_value' => $student->activeBarcode?->barcode_value,
                    'class_id' => $student->currentClassPlacement?->class_id,
                    'class_name' => $student->currentClassPlacement?->classGroup?->display_name,
                    'academic_year_id' => $student->currentClassPlacement?->academic_year_id,
                ];
            })
            ->values()
            ->toArray();
    }

    public function getDeviceMonitoring()
    {
        return AttendanceDevice::withCount([
            'attendanceRecords as total_scans',
            'syncLogs as pending_count' => fn($q) => $q->pending(),
            'syncLogs as failed_count' => fn($q) => $q->failed(),
            'syncLogs as synchronized_count' => fn($q) => $q->synchronized(),
        ])
            ->get()
            ->map(fn(AttendanceDevice $device) => [
                'id' => $device->id,
                'name' => $device->name,
                'device_code' => $device->device_code,
                'is_active' => $device->is_active,
                'last_sync_at' => $device->last_sync_at?->toISOString(),
                'total_scans' => $device->total_scans,
                'pending_count' => $device->pending_count,
                'failed_count' => $device->failed_count,
                'synchronized_count' => $device->synchronized_count,
                'notes' => $device->notes,
            ])->toArray();
    }

    public function getDeviceSyncHistory(int $deviceId, int $perPage = 20)
    {
        $perPage = min(max($perPage, 1), 100);

        return AttendanceSyncLog::where('device_id', $deviceId)
            ->latest('synced_at')
            ->paginate($perPage);
    }

    public function retryFailedSync(AttendanceSyncLog $syncLog)
    {
        return DB::transaction(function () use ($syncLog) {
            $lockedLog = AttendanceSyncLog::whereKey($syncLog->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLog->status !== 'failed') {
                throw new DomainException('Hanya transaksi dengan status failed yang dapat di-retry.');
            }

            if (empty($lockedLog->transaction_uuid)) {
                throw new DomainException('Transaksi ini tidak memiliki UUID dan tidak dapat di-retry dari server.');
            }

            $previousError = $lockedLog->error_message;
            $existing = AttendanceRecord::byTransactionUuid($lockedLog->transaction_uuid)->first();

            if ($existing) {
                $lockedLog->update([
                    'status' => 'synchronized',
                    'error_message' => 'Resolved via manual retry: record already exists.',
                ]);

                activity()
                    ->performedOn($lockedLog)
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'transaction_uuid' => $lockedLog->transaction_uuid,
                        'action' => 'manual_retry_resolved',
                        'previous_error' => $previousError,
                    ])
                    ->log('Failed sync manually retried (already resolved)');

                return [
                    'message' => 'Transaksi sudah berhasil disinkronkan sebelumnya. Status diperbarui.',
                    'resolved' => true,
                    'attendance_record_id' => $existing->id,
                ];
            }

            $lockedLog->update([
                'status' => 'pending',
                'retry_count' => $lockedLog->retry_count + 1,
                'error_message' => 'Manual retry initiated by admin. Waiting for device to re-submit.',
            ]);

            activity()
                ->performedOn($lockedLog)
                ->causedBy(Auth::user())
                ->withProperties([
                    'transaction_uuid' => $lockedLog->transaction_uuid,
                    'device_id' => $lockedLog->device_id,
                    'action' => 'manual_retry_initiated',
                    'previous_error' => $previousError,
                ])
                ->log('Failed sync manually retried by admin');

            return [
                'message' => 'Retry manual dicatat. Perangkat akan mencoba sinkronisasi ulang saat online berikutnya.',
                'resolved' => false,
                'retry_count' => $lockedLog->retry_count,
            ];
        });
    }

    private function generateUniqueDeviceCode()
    {
        $maxAttempts = 10;

        for ($i = 0; $i < $maxAttempts; $i++) {
            $candidate = 'DEV-' . strtoupper(Str::random(8));

            if (!AttendanceDevice::where('device_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Gagal menghasilkan kode perangkat unik.');
    }
}
