<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceDevice;
use App\Services\AttendanceService;
use DomainException;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function store(StoreAttendanceRequest $request)
    {
        $device = $request->user('sanctum');

        if (!$device instanceof AttendanceDevice || !$device->isActive()) {
            return response()->json([
                'message' => 'Perangkat tidak valid atau sedang dinonaktifkan.'
            ], 403);
        }

        $validated = $request->validated();
        $isOfflineSync = $request->boolean('is_offline_sync', false);

        try {
            $result = $this->attendanceService->processScan([
                'barcode_value' => $validated['barcode_value'],
                'scanned_at' => $validated['scanned_at'],
                'transaction_uuid' => $validated['transaction_uuid'],
                'device_id' => $device?->id,
            ], $isOfflineSync);

            // log sync succes
            $this->attendanceService->logSync(
                $device?->id,
                $validated['transaction_uuid'],
                true
            );

            // update last_sync_at device
            $device?->markAsSynced();
            return response()->json([
                'message' => $result['message'],
                'data' => new AttendanceRecordResource($result['record']),
                'duplicate' => $result['duplicate'],
            ], $result['duplicate'] ? 200 : 201);
        } catch (DomainException $e) {
            $this->attendanceService->logSync(
                $device?->id,
                $validated['transaction_uuid'],
                false,
                0,
                $e->getMessage()
            );

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
