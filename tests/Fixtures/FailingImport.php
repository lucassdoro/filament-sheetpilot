<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use RuntimeException;

class FailingImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        throw new RuntimeException('Custom import failed');
    }
}
