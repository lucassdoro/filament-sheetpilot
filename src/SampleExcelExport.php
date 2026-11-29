<?php

namespace LucasDoro\SheetPilot;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SampleExcelExport implements FromCollection, WithHeadings
{
    public function __construct(
        public array $data,
    ) {}

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return array_keys($this->data[0] ?? []);
    }
}
