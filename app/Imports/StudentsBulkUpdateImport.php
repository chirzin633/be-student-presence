<?php

namespace App\Imports;

use App\Models\Student;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentsBulkUpdateImport implements ToCollection, WithHeadingRow
{

    private array $errors = [];
    private array $validRows = [];

    public function collection(Collection $rows): void
    {
        // load semua siswa yg NISnya ada di file
        $nisList = $rows->map(fn($row) => trim((string) ($row['nis'] ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        $existingStudents = Student::whereIn('nis', $nisList)->get()->keyBy('nis');

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $rowData = $this->normalizeRow($row);
            $rowErrors = [];

            // NIS wajib ada untuk matching
            if (empty($rowData['nis'])) {
                $rowErrors[] = 'NIS wajib diisi untuk pencocokan.';
            } elseif (!$existingStudents->has($rowData['nis'])) {
                $rowErrors[] = "NIS {$rowData['nis']} tidak ditemukan di sistem.";
            }

            // validasi tanggal jika diisi
            if ($rowData['date_of_birth_raw'] !== '' && $rowData['date_of_birth'] === null) {
                $rowErrors[] = 'Format tanggal lahir tidak valid.';
            }
            unset($rowData['date_of_birth_raw']);

            // validasi gender jika diisi
            if (!empty($rowData['gender']) && !in_array(strtoupper($rowData['gender']), ['L', 'P'])) {
                $rowErrors[] = 'Gender harus L atau P.';
            }

            if (!empty($rowErrors)) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'nis' => $rowData['nis'] ?? '-',
                    'errors' => $rowErrors,
                ];
            } else {
                $student = $existingStudents->get($rowData['nis']);
                $changes = $this->detectChanges($student, $rowData);

                if (!empty($changes)) {
                    $this->validRows[] = [
                        'nis' => $rowData['nis'],
                        'student_id' => $student->id,
                        'changes' => $changes,
                    ];
                }
            }
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getValidRows()
    {
        return $this->validRows;
    }

    public function isValid()
    {
        return empty($this->errors);
    }

    private function detectChanges(Student $student, $rowData)
    {
        $changes = [];
        $fieldMap = [
            'full_name' => 'full_name',
            'gender' => 'gender',
            'place_of_birth' => 'place_of_birth',
            'date_of_birth' => 'date_of_birth',
            'address' => 'address',
        ];

        foreach ($fieldMap as $excelField => $dbField) {
            if (!empty($rowData[$excelField])) {
                $newValue = $rowData[$excelField];
                $oldValue = $student->{$dbField};

                // normalisasi untuk perbandingan
                if ($dbField === 'gender') {
                    $newValue = strtoupper($newValue);
                }
                if ($dbField === 'date_of_birth' && $oldValue) {
                    $oldValue = Carbon::parse($oldValue)->toDateString();
                    $newValue = Carbon::parse($newValue)->toDateString();
                }

                if ((string) $oldValue !== (string) $newValue) {
                    $changes[$dbField] = [
                        'old' => $oldValue,
                        'new' => $newValue,
                    ];
                }
            }
        }

        return $changes;
    }

    private function normalizeRow(Collection $row)
    {
        $rawDate = $row['tanggal_lahir_yyyy_mm_dd']
            ?? $row['tanggal_lahir']
            ?? $row['date_of_birth']
            ?? '';

        return [
            'nis' => trim((string) ($row['nis'] ?? '')),
            'full_name' => trim((string) ($row['nama_lengkap'] ?? $row['full_name'] ?? '')),
            'gender' => strtoupper(trim((string) ($row['gender_lp'] ?? $row['gender'] ?? $row['jenis_kelamin'] ?? ''))),
            'place_of_birth' => trim((string) ($row['tempat_lahir'] ?? $row['place_of_birth'] ?? '')),
            'date_of_birth' => $this->parseDate($rawDate),
            'date_of_birth_raw' => is_string($rawDate) ? trim($rawDate) : (string) $rawDate,
            'address' => trim((string) ($row['alamat'] ?? $row['address'] ?? '')),
        ];
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))
                    ->toDateString();
            }

            return Carbon::parse(trim((string) $value))->toDateString();
        } catch (Exception) {
            return null;
        }
    }
}
