<?php

namespace App\Services;

use App\Imports\StudentImport;
use App\Imports\StudentsBulkUpdateImport;
use App\Models\Student;
use App\Models\StudentBarcode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportService
{
    public function __construct(private BarcodeService $barcodeService) {}

    public function previewImport(UploadedFile $file)
    {
        $import = new StudentImport();
        Excel::import($import, $file);

        return [
            'is_valid' => $import->isValid(),
            'total_rows' => count($import->getValidRows()) + count($import->getErrors()),
            'valid_count' => count($import->getValidRows()),
            'error_count' => count($import->getErrors()),
            'errors' => $import->getErrors(),
            'valid_rows' => $import->getValidRows(),
        ];
    }

    public function confirmImport($validRows)
    {
        $created = 0;

        $validRows = collect($validRows)
            ->sortByDesc(fn($row) => !empty($row['barcode_value']))
            ->values()
            ->all();

        DB::transaction(function () use ($validRows, &$created) {
            foreach ($validRows as $row) {
                $student = Student::create([
                    'nis' => $row['nis'],
                    'full_name' => $row['full_name'],
                    'gender' => $row['gender'],
                    'place_of_birth' => $row['place_of_birth'] ?? null,
                    'date_of_birth' => !empty($row['date_of_birth']) ? $row['date_of_birth'] : null,
                    'address' => $row['address'] ?? null,
                    'is_active' => true,
                ]);

                if (!empty($row['barcode_value'])) {
                    StudentBarcode::create([
                        'student_id' => $student->id,
                        'barcode_value' => $row['barcode_value'],
                        'is_active' => true,
                        'reason' => 'initial_import',
                    ]);
                } else {
                    $this->barcodeService->createUniqueBarcode($student->id, 'initial');
                }

                $created++;
            }
        });

        activity()
            ->causedBy(Auth::user())
            ->withProperties(['total_created' => $created])
            ->log('Students imported via Excel');

        return [
            'message' => "{$created} siswa berhasil diimport.",
            'created' => $created,
        ];
    }

    public function previewBulkUpdate(UploadedFile $file)
    {
        $import = new StudentsBulkUpdateImport();
        Excel::import($import, $file);

        return [
            'is_valid' => $import->isValid(),
            'total_rows' => count($import->getValidRows()) + count($import->getErrors()),
            'valid_count' => count($import->getValidRows()),
            'error_count' => count($import->getErrors()),
            'errors' => $import->getErrors(),
            'changes_preview' => $import->getValidRows(),
        ];
    }

    public function confirmBulkUpdate($validRows)
    {
        $updated = 0;

        DB::transaction(function () use ($validRows, &$updated) {
            foreach ($validRows as $row) {
                $student = Student::findOrFail($row['student_id']);
                $oldAttributes = $student->getOriginal();

                $allowedFields = ['full_name', 'gender', 'place_of_birth', 'date_of_birth', 'address'];
                $updateData = [];
                foreach ($row['changes'] as $field => $change) {
                    if (in_array($field, $allowedFields, true) && is_array($change) && array_key_exists('new', $change)) {
                        $updateData[$field] = $change['new'];
                    }
                }

                if (empty($updateData)) {
                    continue;
                }

                $student->update($updateData);

                activity()
                    ->performedOn($student)
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'old' => array_intersect_key($oldAttributes, $updateData),
                        'attributes' => $updateData,
                        'source' => 'bulk_update_excel',
                    ])
                    ->log('Student updated via bulk Excel import');

                $updated++;
            }
        });

        return [
            'message' => "{$updated} siswa berhasil diperbarui.",
            'updated' => $updated,
        ];
    }
}
