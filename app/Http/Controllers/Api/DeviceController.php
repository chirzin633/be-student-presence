<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterDeviceRequest;
use App\Http\Resources\AttendanceDeviceResource;
use App\Http\Resources\AttendanceSyncLogResource;
use App\Models\AttendanceDevice;
use App\Models\SchoolCalendar;
use App\Models\SchoolSetting;
use App\Services\DeviceService;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private DeviceService $deviceService) {}

    public function register(RegisterDeviceRequest $request)
    {
        $result = $this->deviceService->registerDevice($request->validated());

        return response()->json([
            'message' => 'Perangkat berhasil didaftarkan.',
            'data' => [
                'device' => new AttendanceDeviceResource($result['device']),
                // ⚠️ TOKEN HANYA DITAMPILKAN SEKALI INI
                // Simpan token ini dengan aman. Tidak bisa dilihat lagi.
                'token' => $result['plain_text_token'],
            ]
        ], 201);
    }

    public function monitoring()
    {
        $monitoring = $this->deviceService->getDeviceMonitoring();

        return response()->json([
            'data' => $monitoring,
        ]);
    }

    public function syncHistory(Request $request, AttendanceDevice $device)
    {

        $history = $this->deviceService->getDeviceSyncHistory(
            $device->id,
            $request->integer('per_page', 20)
        );

        return response()->json([
            'data' => AttendanceSyncLogResource::collection($history->items()),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    public function disable(AttendanceDevice $device)
    {
        $this->deviceService->disableDevice($device);

        return response()->json([
            'message' => 'Perangkat berhasil dinonaktifkan.',
        ]);
    }

    public function syncData()
    {
        $students = $this->deviceService->getSyncStudentData();
        $setting = SchoolSetting::getActive();
        $today = now('Asia/Jakarta')->toDateString();

        return response()->json([
            'data' => $students,
            'settings' => $setting ? [
                'timezone' => 'Asia/Jakarta',
                'school_days' => $setting->schoolDays(),
                'opening_time' => $setting->attendance_opening_time->format('H:i'),
                'on_time_deadline' => $setting->on_time_deadline->format('H:i'),
                'closing_time' => $setting->attendance_closing_time->format('H:i'),
            ] : null,
            'holidays' => SchoolCalendar::nonSchoolDays()
                ->where('end_date', '>=', $today)
                ->orderBy('start_date')
                ->get()
                ->map(fn($h) => [
                    'start_date' => $h->start_date->toDateString(),
                    'end_date' => $h->end_date->toDateString(),
                    'title' => $h->title,
                ]),
            'generated_at' => now()->toISOString(),
            'total_records' => count($students),
        ]);
    }
}
