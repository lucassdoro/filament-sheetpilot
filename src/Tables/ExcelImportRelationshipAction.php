<?php

namespace LucasDoro\SheetPilot\Tables;

use Filament\Actions\Action;
use LucasDoro\SheetPilot\Concerns\HasExcelImportAction;
use LucasDoro\SheetPilot\DefaultRelationshipImport;

class ExcelImportRelationshipAction extends Action
{
    use HasExcelImportAction;

    protected string $importClass = DefaultRelationshipImport::class;

    protected function getDefaultImportClass(): string
    {
        return DefaultRelationshipImport::class;
    }

    protected function makeImportObject($livewire): object
    {
        return new $this->importClass(
            $this->getModel(),
            $this->importClassAttributes,
            $this->additionalData,
            method_exists($livewire, 'getOwnerRecord') ? $livewire->getOwnerRecord() : null,
            method_exists($livewire, 'getRelationship') ? $livewire->getRelationship() : null,
            $this->table ?? (method_exists($livewire, 'getTable') ? $livewire->getTable() : null),
        );
    }
}
