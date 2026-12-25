<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeLevelRequest;
use App\Http\Requests\UpdateGradeLevelRequest;
use App\Http\Resources\GradeLevelResource;
use App\Models\GradeLevel;
use App\Services\GradeLevelService;
use Illuminate\Http\Request;

class GradeLevelController extends Controller
{
    public function __construct(private GradeLevelService $service) {}

    public function index(Request $request)
    {
        $grades = $this->service->list($request->only(['search', 'is_active', 'per_page']));

        return response()->json([
            'data' => GradeLevelResource::collection($grades->items()),
            'meta' => [
                'current_page' => $grades->currentPage(),
                'last_page' => $grades->lastPage(),
                'per_page' => $grades->perPage(),
                'total' => $grades->total(),
            ]
        ]);
    }

    public function show(GradeLevel $gradeLevel)
    {
        return response()->json([
            'data' => new GradeLevelResource($gradeLevel),
        ]);
    }

    public function store(StoreGradeLevelRequest $request)
    {
        $grade = $this->service->create($request->validated());

        return response()->json([
            'message' => 'Tingkatan berhasil ditambahkan.',
            'data' => new GradeLevelResource($grade),
        ], 201);
    }

    public function update(UpdateGradeLevelRequest $request, GradeLevel $gradeLevel)
    {
        $grade = $this->service->update($gradeLevel, $request->validated());

        return response()->json([
            'message' => 'Tingkatan berhasil diperbarui.',
            'data' => new GradeLevelResource($grade),
        ]);
    }

    public function deactivate(GradeLevel $gradeLevel)
    {
        $this->service->deactivate($gradeLevel);

        return response()->json([
            'message' => 'Tingkatan berhasil dinonaktifkan.',
        ]);
    }
}
