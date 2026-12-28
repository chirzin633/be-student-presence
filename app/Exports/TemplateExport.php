<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;

class TemplateExport implements FromCollection
{
    public function __construct(private array $rows) {}

    public function collection(): Collection
    {
        return collect(array_slice($this->rows, 1));
    }

    public function headings()
    {
        return $this->rows[0];
    }
}
