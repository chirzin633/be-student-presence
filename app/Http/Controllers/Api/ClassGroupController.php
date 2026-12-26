<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClassGroupRequest;
use App\Http\Requests\UpdateClassGroupRequest;
use App\Http\Resources\ClassGroupResource;
use App\Models\ClassGroup;
use App\Services\ClassGroupService;
use Illuminate\Http\Request;

class ClassGroupController extends Controller
{
    public function __construct(private ClassGroupService $service) {}

    public function index(Request $request)
    {
        $classes = $this->service->list($request->only([
            'search',
            'academic_year_id',
            'grade_level_id',
            'major_id',
            'is_active',
            'per_page',
        ]));

        return response()->json([
            'data' => ClassGroupResource::collection($classes->items()),
            'meta' => [
                'current_page' => $classes->currentPage(),
                'last_page' => $classes->lastPage(),
                'per_page' => $classes->perPage(),
                'total' => $classes->total(),
            ],
        ]);
    }

    public function show(ClassGroup $classGroup)
    {
        $classGroup->load(['academicYear', 'gradeLevel', 'major']);

        return response()->json([
            'data' => new ClassGroupResource($classGroup),
        ]);
    }

    public function store(StoreClassGroupRequest $request)
    {
        $class = $this->service->create($request->validated());

        return response()->json([
            'message' => 'Kelas berhasil ditambahkan.',
            'data' => new ClassGroupResource($class),
        ], 201);
    }

    public function update(UpdateClassGroupRequest $request, ClassGroup $classGroup)
    {
        $class = $this->service->update($classGroup, $request->validated());

        return response()->json([
            'message' => 'Kelas berhasil diperbarui.',
            'data' => new ClassGroupResource($class),
        ]);
    }

    public function deactivate(ClassGroup $classGroup)
    {
        $this->service->deactivate($classGroup);

        return response()->json([
            'message' => 'Kelas berhasil dinonaktifkan.',
        ]);
    }
}
