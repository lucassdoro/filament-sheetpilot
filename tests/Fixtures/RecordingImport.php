<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\DefaultImport;

class RecordingImport extends DefaultImport
{
    public static array $received = [];

    public function collection(Collection $collection)
    {
        static::$received = [
            'model' => $this->model,
            'attributes' => $this->attributes,
            'additionalData' => $this->additionalData,
            'customImportData' => $this->customImportData,
            'rows' => $collection->count(),
        ];

        return $collection;
    }
}
