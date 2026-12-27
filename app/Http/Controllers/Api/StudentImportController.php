<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportController extends Controller
{
    public function __construct(private StudentImportService $importService) {}

    public function downloadTemplate()
    {
        $template = [
            ['NIS', 'Nama Lengkap', 'Gender', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Barcode'],
            ['2026003', 'Contoh Siswa', 'L', 'Jakarta', '2010-05-20', 'Jl. Contoh No. 1', 'STD-2026-0003'],
        ];

        return $this->downloadExcelTemplate($template, 'template-import-siswa.xlsx');
    }

    public function downloadBulkUpdateTemplate()
    {
        $template = [
            ['NIS', 'Nama Lengkap', 'Gender', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat'],
            ['2026003', 'Contoh Siswa Updated', 'L', 'Jakarta', '2010-05-20', 'Jl. Contoh Baru No. 2'],
        ];

        return $this->downloadExcelTemplate($template, 'template-bulk-update-siswa.xlsx');
    }

    public function previewImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diupload.',
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $result = $this->importService->previewImport($request->file('file'));

        return response()->json([
            'data' => $result,
        ]);
    }

    public function confirmImport(Request $request)
    {
        $validated = $request->validate([
            'valid_rows' => ['required', 'array', 'min:1'],
            'valid_rows.*.nis' => ['required', 'string', 'max:50', 'distinct', 'unique:students,nis'],
            'valid_rows.*.full_name' => ['required', 'string', 'max:255'],
            'valid_rows.*.gender' => ['required', 'in:L,P'],
            'valid_rows.*.place_of_birth' => ['nullable', 'string', 'max:100'],
            'valid_rows.*.date_of_birth' => ['nullable', 'date'],
            'valid_rows.*.address' => ['nullable', 'string', 'max:1000'],
            'valid_rows.*.barcode_value' => ['required', 'string', 'max:100', 'distinct', 'unique:student_barcodes,barcode_value'],
        ]);

        $result = $this->importService->confirmImport($validated['valid_rows']);

        return response()->json([
            'message' => $result['message'],
            'data' => ['created' => $result['created']],
        ], 201);
    }

    public function previewBulkUpdate(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diupload.',
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $result = $this->importService->previewBulkUpdate($request->file('file'));

        return response()->json([
            'data' => $result,
        ]);
    }

    public function confirmBulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'valid_rows' => ['required', 'array', 'min:1'],
            'valid_rows.*.nis' => ['required', 'string'],
            'valid_rows.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'valid_rows.*.changes' => ['required', 'array'],
        ]);

        $result = $this->importService->confirmBulkUpdate($validated['valid_rows']);

        return response()->json([
            'message' => $result['message'],
            'data' => ['updated' => $result['updated']],
        ]);
    }

    private function downloadExcelTemplate(array $template, string $filename)
    {
        return Excel::download(new class($template) implements FromCollection, WithHeadings {
            public function __construct(private array $data) {}

            public function collection(): Collection
            {
                return collect(array_slice($this->data, 1));
            }

            public function headings(): array
            {
                return $this->data[0];
            }
        }, $filename);
    }
}
