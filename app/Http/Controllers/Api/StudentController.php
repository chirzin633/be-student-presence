<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(private StudentService $studentService) {}

    public function index(Request $request)
    {
        $students = $this->studentService->listStudents($request->only([
            'search',
            'is_active',
            'class_id',
            'per_page',
        ]));

        return response()->json([
            'data' => StudentResource::collection($students->items()),
            'meta' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
            ],
        ]);
    }

    public function show(Student $student)
    {
        $student->load(['activeBarcode', 'currentClassPlacement.classGroup.gradeLevel', 'currentClassPlacement.classGroup.major']);

        return response()->json([
            'data' => new StudentResource($student)
        ]);
    }

    public function store(StoreStudentRequest $request)
    {
        $student = $this->studentService->createStudent($request->validated());

        return response()->json([
            'message' => 'Siswa berhasil ditambahkan.',
            'data' => new StudentResource($student)
        ], 201);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $student = $this->studentService->updateStudent($student, $request->validated());

        return response()->json([
            'message' => 'Data siswa berhasil diperbarui.',
            'data' => new StudentResource($student),
        ]);
    }

    public function deactivate(Student $student)
    {
        $this->studentService->deactivateStudent($student);

        return response()->json([
            'message' => 'Siswa berhasil dinonaktifkan.',
        ]);
    }

    public function reactivate(Request $request, Student $student)
    {
        $reactivateBarcode = $request->boolean('reactivate_barcode', false);

        $student = $this->studentService->reactivateStudent($student, $reactivateBarcode);

        return response()->json([
            'message' => 'Siswa berhasil diaktifkan kembali.',
            'data' => new StudentResource($student)
        ]);
    }
}
