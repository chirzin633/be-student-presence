<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSyncLog;
use App\Services\DeviceService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;

class AttendanceSyncLogController extends Controller
{
    public function __construct(private DeviceService $deviceService) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'device_id' => ['nullable', 'integer', 'exists:attendance_devices,id'],
            'status' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'transaction_uuid' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AttendanceSyncLog::with('device:id,name,device_code');

        // filter by device
        if (!empty($filters['device_id'])) {
            $query->where('device_id', $filters['device_id']);
        }

        // filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // filter by date range
        if (!empty($filters['start_date'])) {
            $start = Carbon::createFromFormat('!Y-m-d', $filters['start_date'], 'Asia/Jakarta')
                ->startOfDay()
                ->utc();
            $query->where('synced_at', '>=', $start);
        }
        if (!empty($filters['end_date'])) {
            $end = Carbon::createFromFormat('!Y-m-d', $filters['end_date'], 'Asia/Jakarta')
                ->endOfDay()
                ->utc();
            $query->where('synced_at', '<=', $end);
        }

        // filter by transaction UUID
        if (! empty($filters['transaction_uuid'])) {
            $query->where('transaction_uuid', $filters['transaction_uuid']);
        }

        $logs = $query->latest('synced_at')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id' => $log->id,
                'device' => $log->device ? [
                    'id' => $log->device->id,
                    'name' => $log->device->name,
                    'device_code' => $log->device->device_code,
                ] : null,
                'transaction_uuid' => $log->transaction_uuid,
                'status' => $log->status,
                'retry_count' => $log->retry_count,
                'records_processed' => $log->records_processed,
                'error_message' => $log->error_message,
                'synced_at' => $log->synced_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function retry(AttendanceSyncLog $syncLog)
    {
        try {
            $result = $this->deviceService->retryFailedSync($syncLog);

            return response()->json([
                'message' => $result['message'],
                'data' => $result,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
