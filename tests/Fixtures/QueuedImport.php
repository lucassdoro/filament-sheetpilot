<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QueuedImport implements ShouldQueue, ToCollection, WithHeadingRow
{
    public function collection(Collection $collection) {}
}
