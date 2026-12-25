<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMajorRequest;
use App\Http\Requests\UpdateMajorRequest;
use App\Http\Resources\MajorResource;
use App\Models\Major;
use App\Services\MajorService;
use Illuminate\Http\Request;

class MajorController extends Controller
{
    public function __construct(private MajorService $service) {}

    public function index(Request $request)
    {
        $majors = $this->service->list($request->only(['search', 'is_active', 'per_page']));

        return response()->json([
            'data' => MajorResource::collection($majors->items()),
            'meta' => [
                'current_page' => $majors->currentPage(),
                'last_page' => $majors->lastPage(),
                'per_page' => $majors->perPage(),
                'total' => $majors->total(),
            ],
        ]);
    }

    public function show(Major $major)
    {
        return response()->json([
            'data' => new MajorResource($major),
        ]);
    }

    public function store(StoreMajorRequest $request)
    {
        $major = $this->service->create($request->validated());

        return response()->json([
            'message' => 'Jurusan berhasil ditambahkan.',
            'data' => new MajorResource($major),
        ], 201);
    }

    public function update(UpdateMajorRequest $request, Major $major)
    {
        $major = $this->service->update($major, $request->validated());

        return response()->json([
            'message' => 'Jurusan berhasil diperbarui.',
            'data' => new MajorResource($major),
        ]);
    }

    public function deactivate(Major $major)
    {
        $this->service->deactivate($major);

        return response()->json([
            'message' => 'Jurusan berhasil dinonaktifkan.',
        ]);
    }
}
