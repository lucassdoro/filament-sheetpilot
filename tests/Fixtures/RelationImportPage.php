<?php

namespace LucasDoro\SheetPilot\Tests\Fixtures;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Component;
use LucasDoro\SheetPilot\Tables\ExcelImportRelationshipAction;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Team;

class RelationImportPage extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public Team $team;

    public static bool $allowCreate = true;

    public static bool $authorizeCreate = false;

    public function importAction(): ExcelImportRelationshipAction
    {
        $action = ExcelImportRelationshipAction::make()->model(Contact::class);

        return static::$authorizeCreate ? $action->authorizeCreate() : $action;
    }

    protected function canCreate(): bool
    {
        return static::$allowCreate;
    }

    public function getOwnerRecord(): Team
    {
        return $this->team;
    }

    public function getRelationship(): HasMany
    {
        return $this->team->contacts();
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
