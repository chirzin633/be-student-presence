<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentBarcode;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Picqer\Barcode\BarcodeGeneratorPNG;
use RuntimeException;

class BarcodeService
{
    public function replaceBarcode(Student $student, $reason)
    {

        return DB::transaction(function () use ($student, $reason) {

            $lockedStudent = Student::lockForUpdate()->findOrFail($student->id);

            // nonaktifkan barcode untuk siswa
            $oldBarcodes = $lockedStudent->barcodes()
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            foreach ($oldBarcodes as $oldBarcode) {
                $oldBarcode->update(['is_active' => false]);
            }

            // genarate barcode baru
            $newBarcode = $this->createUniqueBarcode($lockedStudent->id, $reason);

            activity()
                ->performedOn($lockedStudent)
                ->withProperties([
                    'old_barcodes_deactivated' => $oldBarcodes->pluck('barcode_value')->toArray(),
                    'new_barcode_value' => $newBarcode->barcode_value,
                    'reason' => $reason,
                ])
                ->log('Student barcode replaced');

            return $newBarcode;
        });
    }

    public function generateBarcodeImage($barcodeValue)
    {
        $generator = new BarcodeGeneratorPNG();
        return $generator->getBarcode(
            $barcodeValue,
            BarcodeGeneratorPNG::TYPE_CODE_128,
            2,
            60
        );
    }

    public function createUniqueBarcode($studentId, $reason)
    {
        $year = Carbon::now('Asia/Jakarta')->year;
        $prefix = "STD-{$year}-";

        for ($i = 0; $i < 5; $i++) {
            $lastSeq = StudentBarcode::withTrashed()
                ->where('barcode_value', 'like', "{$prefix}%")
                ->selectRaw('MAX(CAST(SUBSTRING(barcode_value, ?) AS UNSIGNED)) AS seq', [strlen($prefix) + 1])
                ->lockForUpdate()
                ->first()?->seq;

            try {
                return StudentBarcode::create([
                    'student_id' => $studentId,
                    'barcode_value' => sprintf('%s%04d', $prefix, (int) $lastSeq + 1),
                    'is_active' => true,
                    'reason' => $reason,
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('Gagal menghasilkan barcode unik.');
    }
}
