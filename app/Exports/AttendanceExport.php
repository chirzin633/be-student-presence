<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Override;

class AttendanceExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private Collection $data, private string $title = 'Laporan Absensi') {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Tahun Ajaran',
            'Status Absensi',
            'Status Kedatangan',
            'Waktu Scan (WIB)',
        ];
    }

    #[Override]
    public function title(): string
    {
        return $this->title;
    }
}
