<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignHomeroomRequest;
use App\Http\Requests\AssignTeacherRequest;
use App\Services\TeacherAssignmentService;

class TeacherAssignmentController extends Controller
{
    public function __construct(private TeacherAssignmentService $assignmentService) {}

    public function assignTeaching(AssignTeacherRequest $request)
    {
        $data = $request->validated();

        $assignment = $this->assignmentService->assignTeaching(
            $data['user_id'],
            $data['class_id'],
            $data['academic_year_id']
        );

        return response()->json([
            'message' => 'Guru berhasil ditugaskan ke kelas.',
            'data' => [
                'id' => $assignment->id,
                'user_id' => $assignment->user_id,
                'class_id' => $assignment->class_id,
                'academic_year_id' => $assignment->academic_year_id,
                'is_active' => $assignment->is_active,
            ],
        ], 201);
    }

    public function unassignTeaching(AssignTeacherRequest $request)
    {
        $data = $request->validated();

        $this->assignmentService->unassignTeaching(
            $data['user_id'],
            $data['class_id'],
            $data['academic_year_id']
        );

        return response()->json([
            'message' => 'Penugasan guru berhasil dicabut.',
        ]);
    }

    public function assignHomeroom(AssignHomeroomRequest $request)
    {
        $data = $request->validated();

        $assignment = $this->assignmentService->assignHomeroom(
            $data['user_id'],
            $data['class_id'],
            $data['academic_year_id']
        );

        return response()->json([
            'message' => 'Wali kelas berhasil ditugaskan.',
            'data' => [
                'id' => $assignment->id,
                'user_id' => $assignment->user_id,
                'class_id' => $assignment->class_id,
                'academic_year_id' => $assignment->academic_year_id,
                'is_active' => $assignment->is_active
            ],
        ], 201);
    }

    public function unassignHomeroom(AssignHomeroomRequest $request)
    {
        $data = $request->validated();

        $this->assignmentService->unassignHomeroom(
            $data['class_id'],
            $data['academic_year_id']
        );

        return response()->json([
            'message' => 'Penugasan wali kelas berhasil dicabut.',
        ]);
    }
}
