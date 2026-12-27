<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\StudentBarcode;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentImport implements ToCollection, WithHeadingRow
{
    private array $errors = [];
    private array $validRows = [];

    public function collection(Collection $rows): void
    {
        // ambil semua NIS dan barcode yang sudah ada untuk cek duplikasi
        $existingNis = Student::pluck('nis')->toArray();
        $existingBarcodes = StudentBarcode::where('is_active', true)->pluck('barcode_value')->toArray();

        $fileNis = [];
        $fileBarcodes = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 karena heading row + zero-indexed
            $rowData = $this->normalizeRow($row);
            $rowErrors = [];

            // validasi field wajib
            if (empty($rowData['nis'])) {
                $rowErrors[] = 'NIS wajib diisi.';
            }
            if (empty($rowData['full_name'])) {
                $rowErrors[] = 'Nama lengkap wajib diisi.';
            }
            if (empty($rowData['gender'])) {
                $rowErrors[] = 'Gender wajib diisi (L/P).';
            } elseif (!in_array(strtoupper($rowData['gender']), ['L', 'P'])) {
                $rowErrors[] = 'Gender harus L atau P.';
            }
            if (empty($rowData['barcode_value'])) {
                $rowErrors[] = 'Barcode wajib diisi.';
            }

            // validasi form tanggal
            if ($rowData['date_of_birth_raw'] !== '' && $rowData['date_of_birth'] === null) {
                $rowErrors[] = 'Format tanggal lahir tidak valid.';
            }
            unset($rowData['date_of_birth_raw']);

            // cek duplikasi NIS di database
            if (!empty($rowData['nis']) && in_array($rowData['nis'], $existingNis)) {
                $rowErrors[] = "NIS {$rowData['nis']} sudah terdaftar di sistem.";
            }

            // cek duplikasi NIS dalam file
            if (!empty($rowData['nis'])) {
                if (in_array($rowData['nis'], $fileNis)) {
                    $rowErrors[] = "NIS {$rowData['nis']} duplikat dalam file.";
                } else {
                    $fileNis[] = $rowData['nis'];
                }
            }

            // cek duplikasi barcode di database
            if (!empty($rowData['barcode_value']) && in_array($rowData['barcode_value'], $existingBarcodes)) {
                $rowErrors[] = "Barcode {$rowData['barcode_value']} sudah digunakan.";
            }

            // cek duplikasi barcode di dalam file
            if (!empty($rowData['barcode_value'])) {
                if (in_array($rowData['barcode_value'], $fileBarcodes)) {
                    $rowErrors[] = "Barcode {$rowData['barcode_value']} duplikat dalam file.";
                } else {
                    $fileBarcodes[] = $rowData['barcode_value'];
                }
            }



            if (!empty($rowErrors)) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'nis' => $rowData['nis'] ?? '-',
                    'name' => $rowData['full_name'] ?? '-',
                    'errors' => $rowErrors,
                ];
            } else {
                $this->validRows[] = $rowData;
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
            'barcode_value' => trim((string) ($row['barcode'] ?? $row['barcode_value'] ?? '')),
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
