<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\EnhancedDefaultImport;

class HookRecordingImport extends EnhancedDefaultImport
{
    public static array $calls = [];

    protected function beforeCollection(Collection $collection): void
    {
        static::$calls[] = 'beforeCollection';
    }

    protected function beforeCreateRecord(array $data, $row): void
    {
        static::$calls[] = 'beforeCreateRecord';
    }

    protected function afterCreateRecord(array $data, $row): void
    {
        static::$calls[] = 'afterCreateRecord';
    }

    protected function afterCollection(Collection $collection): void
    {
        static::$calls[] = 'afterCollection';
    }
}
