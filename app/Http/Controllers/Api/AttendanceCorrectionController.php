<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceCorrectionRequest;
use App\Http\Resources\AttendanceCorrectionResource;
use App\Models\AttendanceRecord;
use App\Services\AttendanceCorrectionService;
use Illuminate\Support\Facades\Gate;

class AttendanceCorrectionController extends Controller
{
    public function __construct(private AttendanceCorrectionService $correctionService) {}

    public function index(AttendanceRecord $attendanceRecord)
    {

        Gate::authorize('view', $attendanceRecord);

        $corrections = $this->correctionService->getCorrectionsForRecord($attendanceRecord->id);

        return response()->json([
            'data' => AttendanceCorrectionResource::collection($corrections),
        ]);
    }

    public function store(StoreAttendanceCorrectionRequest $request, AttendanceRecord $attendanceRecord)
    {
        Gate::authorize('correct', $attendanceRecord);

        $correction = $this->correctionService->createCorrection(
            $attendanceRecord,
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'message' => 'Koreksi absensi berhasil disimpan.',
            'data' => new AttendanceCorrectionResource($correction),
        ], 201);
    }
}
