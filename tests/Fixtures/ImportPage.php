<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Livewire\Component;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

class ImportPage extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public static ?Closure $configureAction = null;

    public static ?string $resource = null;

    public function importAction(): ExcelImportAction
    {
        $action = ExcelImportAction::make();

        if (static::$configureAction) {
            $action = call_user_func(static::$configureAction, $action) ?? $action;
        }

        return $action;
    }

    public static function getResource(): ?string
    {
        return static::$resource;
    }

    public function getModel(): string
    {
        return Contact::class;
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                {{ $this->importAction }}
                <x-filament-actions::modals />
            </div>
        BLADE;
    }
}
