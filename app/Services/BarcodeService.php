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

    private function createUniqueBarcode($studentId, $reason)
    {
        $year = Carbon::now('Asia/Jakarta')->year;
        $prefix = "STD-{$year}-";
        $maxAttempts = 100;

        for ($i = 0; $i < $maxAttempts; $i++) {

            $candidate = $this->nextBarcodeCandidate($year, $prefix);

            try {
                return StudentBarcode::create([
                    'student_id' => $studentId,
                    'barcode_value' => $candidate,
                    'is_active' => true,
                    'reason' => $reason,
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('Gagal menghasilkan barcode unik setelah beberapa percobaan.');
    }

    private function nextBarcodeCandidate($year, $prefix)
    {
        $lastBarcode = StudentBarcode::where('barcode_value', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('barcode_value');

        $lastSeq = $lastBarcode ? (int) substr($lastBarcode, strlen($prefix)) : 0;

        return sprintf('STD-%d-%04d', $year, $lastSeq + 1);
    }
}
