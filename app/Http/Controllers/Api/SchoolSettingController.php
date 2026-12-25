<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSchoolSettingRequest;
use App\Http\Resources\SchoolSettingResource;
use App\Services\SchoolSettingService;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SchoolSettingController extends Controller
{
    public function __construct(private SchoolSettingService $settingService) {}

    public function show()
    {
        $settings = $this->settingService->getSettings();

        if (!$settings) {
            return response()->json([
                'message' => 'Pengaturan sekolah belum dikonfigurasi.',
            ], 404);
        }

        return response()->json([
            'data' => new SchoolSettingResource($settings),
        ]);
    }

    public function update(UpdateSchoolSettingRequest $request)
    {
        $data = $request->validated();
        $oldLogoPath = null;
        $newLogoPath = null;

        // handle logo upload
        if ($request->hasFile('school_logo')) {
            $oldLogoPath = $this->settingService->getSettings()?->school_logo_path;
            $newLogoPath = $request->file('school_logo')->store('school', 'public');
            $data['school_logo_path'] = $newLogoPath;
        }

        // konversi format waktu H:i ke H:i:s untuk database
        foreach (['attendance_opening_time', 'on_time_deadline', 'attendance_closing_time'] as $timeField) {
            if (isset($data[$timeField])) {
                $data[$timeField] .= ':00';
            }
        }

        try {
            $settings = $this->settingService->updateSettings($data);
        } catch (Throwable $e) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            throw $e;
        }

        if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return response()->json([
            'message' => 'Pengaturan sekolah berhasil diperbarui.',
            'data' => new SchoolSettingResource($settings),
        ]);
    }
}
