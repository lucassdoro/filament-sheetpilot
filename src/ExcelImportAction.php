<?php

namespace LucasDoro\SheetPilot;

use Filament\Actions\Action;
use LucasDoro\SheetPilot\Concerns\HasExcelImportAction;

class ExcelImportAction extends Action
{
    use HasExcelImportAction;

    protected string $importClass = DefaultImport::class;
}
