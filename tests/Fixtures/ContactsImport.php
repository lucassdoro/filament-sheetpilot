<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\EnhancedDefaultImport;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

class ContactsImport extends EnhancedDefaultImport
{
    protected function beforeCollection(Collection $collection): void
    {
        $this->validateHeaders(['name', 'email'], $collection);
    }

    protected function beforeCreateRecord(array $data, $row): void
    {
        if (Contact::where('email', $data['email'])->exists()) {
            $this->stopImportWithError("{$data['email']} is already registered.");
        }
    }
}
