<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSyncLog;
use App\Models\SchoolCalendar;
use App\Models\SchoolSetting;
use App\Models\StudentBarcode;
use App\Models\StudentClassPlacement;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function processScan($data, $isOfflineSync = false)
    {
        if (!empty($data['transaction_uuid'])) {
            $existing = AttendanceRecord::byTransactionUuid($data['transaction_uuid'])->first();

            if ($existing) {
                return [
                    'success' => true,
                    'message' => 'Transaksi sudah diproses sebelumnya.',
                    'record' => $existing->loadMissing(['student', 'classGroup.gradeLevel', 'classGroup.major']),
                    'duplicate' => true,
                ];
            }
        }


        return DB::transaction(function () use ($data, $isOfflineSync) {
            $setting = SchoolSetting::getActive();

            if (!$setting) {
                throw new DomainException('Pengaturan jadwal absensi sekolah belum dikonfigurasi.');
            }

            $scanTime = $isOfflineSync ? Carbon::parse($data['scanned_at'])->setTimezone('Asia/Jakarta') : now('Asia/Jakarta');
            $attendanceDate = $scanTime->toDateString();



            // validasi hari sekolah
            if (!SchoolCalendar::checkIsSchoolDay($attendanceDate)) {
                throw new DomainException('Hari ini bukan hari sekolah. Absensi tidak dapat dilakukan.');
            }

            // validasi jendela waktu absensi
            $arrivalStatus = $setting->determineArrivalStatus($scanTime->toIso8601String());
            if ($arrivalStatus === 'not_open') {
                throw new DomainException('Absensi belum terbuka');
            }
            if ($arrivalStatus === 'closed') {
                throw new DomainException('Absensi sudah ditutup. Silakan hubungi petugas sekolah jika ada kendala.');
            }

            // validasi barcode aktif
            $barcode = StudentBarcode::byValue($data['barcode_value'])->first();
            if (!$barcode || (!$barcode->is_active && (!$isOfflineSync || $barcode->updated_at->lte($scanTime)))) {
                throw new DomainException('Barcode tidak ditemukan atau tidak aktif.');
            }

            $student = $barcode->student;
            if (!$student || (!$isOfflineSync && !$student->isActive())) {
                throw new DomainException('Siswa tidak aktif. Absensi tidak dapat dilakukan.');
            }

            // validasi penempatan kelas pada tanggal scan
            $placement = StudentClassPlacement::effectiveOn($attendanceDate)
                ->where('student_id', $student->id)
                ->first();

            if (!$placement) {
                throw new DomainException('Siswa tidak memiliki penempatan kelas aktif pada tanggal ini.');
            }

            // cek duplikasi per siswa per tanggal
            $current = AttendanceRecord::onDate($attendanceDate)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            // absent otomatis yang belum dikoreksi boleh ditimpa scan offline.
            $replaceable = $isOfflineSync
                && $current?->attendance_status === 'absent'
                && $current->device_id === null
                && $current->corrections()->doesntExist();

            if ($current && !$replaceable) {
                throw new DomainException('Anda sudah melakukan absensi hari ini.');
            }

            try {
                // create record absensi
                $attributes = [
                    'student_id' => $student->id,
                    'class_id' => $placement->class_id,
                    'academic_year_id' => $placement->academic_year_id,
                    'device_id' => $data['device_id'] ?? null,
                    'attendance_date' => $attendanceDate,
                    'attendance_status' => 'present',
                    'arrival_status' => $arrivalStatus,
                    'scanned_at' => $scanTime,
                    'synced_at' => now(),
                    'transaction_uuid' => $data['transaction_uuid'] ?? null,
                ];

                if ($replaceable) {
                    $current->update($attributes + ['notes' => null]);
                    $record = $current;

                    activity()
                        ->performedOn($record)
                        ->withProperties([
                            'transaction_uuid' => $attributes['transaction_uuid'],
                            'device_id' => $attributes['device_id'],
                            'scanned_at' => $scanTime->toIso8601String(),
                            'arrival_status' => $arrivalStatus,
                        ])
                        ->log('Auto absence replaced by offline scan');
                } else {
                    $record = AttendanceRecord::create($attributes);
                }
            } catch (UniqueConstraintViolationException) {
                if (!empty($data['transaction_uuid'])) {
                    $existing = AttendanceRecord::byTransactionUuid($data['transaction_uuid'])->first();

                    if ($existing) {
                        return [
                            'success' => true,
                            'message' => 'Transaksi sudah diproses sebelumnya.',
                            'record' => $existing->loadMissing(['student', 'classGroup.gradeLevel', 'classGroup.major']),
                            'duplicate' => true,
                        ];
                    }
                }

                throw new DomainException('Anda sudah melakukan absensi hari ini.');
            }

            $record->loadMissing(['student', 'classGroup.gradeLevel', 'classGroup.major']);

            return [
                'success' => true,
                'message' => 'Absensi berhasil dicatat.',
                'record' => $record,
                'duplicate' => false,
            ];
        });
    }

    // catat log singkronisasi device
    public function logSync($deviceId, $uuid, $success, $processed = 1, $error = null)
    {
        AttendanceSyncLog::create([
            'device_id' => $deviceId,
            'transaction_uuid' => $uuid,
            'status' => $success ? 'synchronized' : 'failed',
            'records_processed' => $processed,
            'error_message' => $error,
            'synced_at' => now(),
        ]);
    }
}
