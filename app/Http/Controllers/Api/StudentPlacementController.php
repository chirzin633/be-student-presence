<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkPromotionConfirmRequest;
use App\Http\Requests\BulkPromotionPreviewRequest;
use App\Http\Requests\PlaceStudentRequest;
use App\Http\Requests\TransferStudentRequest;
use App\Http\Resources\StudentClassPlacementResource;
use App\Models\Student;
use App\Services\StudentPlacementService;

class StudentPlacementController extends Controller
{
    public function __construct(private StudentPlacementService $placementService) {}

    public function place(PlaceStudentRequest $request)
    {
        $data = $request->validated();

        $placement = $this->placementService->placeStudent(
            $data['student_id'],
            $data['class_id'],
            $data['academic_year_id'],
            $data['start_date'],
            $data['reason'] ?? null
        );

        return response()->json([
            'message' => 'Siswa berhasil ditempatkan di kelas.',
            'data' => new StudentClassPlacementResource($placement),
        ], 201);
    }

    public function transfer(TransferStudentRequest $request, Student $student)
    {
        $data = $request->validated();

        $newPlacement = $this->placementService->transferStudent(
            $student->id,
            $data['new_class_id'],
            $data['academic_year_id'],
            $data['effective_date'],
            $data['reason'] ?? null
        );

        return response()->json([
            'message' => 'Transfer siswa berhasil dilakukan.',
            'data' => new StudentClassPlacementResource($newPlacement),
        ]);
    }

    public function previewBulkPromotion(BulkPromotionPreviewRequest $request)
    {
        $preview = $this->placementService->previewBulkPromotion(
            $request->validated()['items']
        );

        return response()->json([
            'data' => $preview
        ]);
    }

    public function confirmBulkPromotion(BulkPromotionConfirmRequest $request)
    {
        $data = $request->validated();


        $results = $this->placementService->confirmBulkPromotion(
            $data['items'],
            $data['new_academic_year_id']
        );

        return response()->json([
            'message' => 'Bulk promotion selesai diproses.',
            'data' => $results,
        ]);
    }
}
