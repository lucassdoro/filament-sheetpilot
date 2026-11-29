<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use LucasDoro\SheetPilot\EnhancedDefaultImport;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

class StopAtThirdRowImport extends EnhancedDefaultImport
{
    public static string $type = 'error';

    protected function beforeCreateRecord(array $data, $row): void
    {
        if (Contact::count() < 2) {
            return;
        }

        match (static::$type) {
            'warning' => $this->stopImportWithWarning('Stopped with warning'),
            'info' => $this->stopImportWithInfo('Stopped with info'),
            'success' => $this->stopImportWithSuccess('Stopped with success'),
            default => $this->stopImportWithError('Stopped with error'),
        };
    }
}
