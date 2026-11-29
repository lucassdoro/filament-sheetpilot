<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\EnhancedDefaultImport;

class HeaderCheckingImport extends EnhancedDefaultImport
{
    protected function beforeCollection(Collection $collection): void
    {
        $this->validateHeaders(['name', 'email', 'phone'], $collection);
    }
}
