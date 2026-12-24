<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReplaceBarcodeRequest;
use App\Http\Resources\StudentBarcodeResource;
use App\Models\Student;
use App\Services\BarcodeService;

class BarcodeController extends Controller
{
    public function __construct(private BarcodeService $barcodeService) {}

    public function replace(ReplaceBarcodeRequest $request, Student $student)
    {
        // validasi siswa aktif
        if (!$student->isActive()) {
            return response()->json([
                'message' => 'Barcode tidak dapat diganti untuk siswa yang tidak aktif.',
            ], 422);
        }

        $newBarcode = $this->barcodeService->replaceBarcode(
            $student,
            $request->validated()['reason']
        );

        return response()->json([
            'message' => 'Barcode berhasil diganti.',
            'data' => new StudentBarcodeResource($newBarcode),
        ]);
    }
}
