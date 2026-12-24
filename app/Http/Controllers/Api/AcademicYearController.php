<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use App\Services\AcademicYearService;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function __construct(private AcademicYearService $service) {}

    public function index(Request $request)
    {
        $years = $this->service->list($request->only(['search', 'is_active', 'per_page']));

        return response()->json([
            'data' => AcademicYearResource::collection($years->items()),
            'meta' => [
                'current_page' => $years->currentPage(),
                'last_page' => $years->lastPage(),
                'per_page' => $years->perPage(),
                'total' => $years->total(),
            ],
        ]);
    }

    public function show(AcademicYear $academicYear)
    {
        return response()->json([
            'data' => new AcademicYearResource($academicYear)
        ]);
    }

    public function store(StoreAcademicYearRequest $request)
    {
        $year = $this->service->create($request->validated());

        return response()->json([
            'message' => 'Tahun ajaran berhasil ditambahkan.',
            'data' => new AcademicYearResource($year),
        ], 201);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear)
    {
        $year = $this->service->update($academicYear, $request->validated());

        return response()->json([
            'message' => 'Tahun ajaran berhasil diperbarui.',
            'data' => new AcademicYearResource($year),
        ]);
    }

    public function deactivate(AcademicYear $academicYear)
    {
        $this->service->deactivate($academicYear);

        return response()->json([
            'message' => 'Tahun ajaran berhasil dinonaktifkan.',
        ]);
    }
}
