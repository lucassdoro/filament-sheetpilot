<?php

namespace LucasDoro\SheetPilot;

use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class DefaultRelationshipImport extends DefaultImport
{
    public function __construct(
        public string $model,
        public array $attributes = [],
        array $additionalData = [],
        public mixed $ownerRecord = null,
        public mixed $relationship = null,
        public ?Table $table = null,
    ) {
        $this->additionalData = $additionalData;
    }

    protected function callCollectionMethod(Collection $collection): mixed
    {
        return call_user_func(
            $this->collectionMethod,
            $this->model,
            $collection,
            $this->additionalData,
            $this->afterValidationMutator,
            $this->relationship,
            $this->table,
        );
    }

    protected function createRecord(array $data): mixed
    {
        $pivotData = [];

        if ($this->relationship instanceof BelongsToMany) {
            $pivotColumns = $this->relationship->getPivotColumns();
            $pivotData = Arr::only($data, $pivotColumns);
            $data = Arr::except($data, $pivotColumns);
        }

        $record = $this->makeRecord($data);

        if (! $this->relationship || $this->relationship instanceof HasManyThrough) {
            $record->save();

            return $record;
        }

        if ($this->relationship instanceof BelongsToMany) {
            return $this->relationship->save($record, $pivotData);
        }

        return $this->relationship->save($record);
    }

    protected function recordCreated(array $data, $row, mixed $record): void
    {
        $this->afterCreateRecord($data, $row, $record);
    }

    protected function afterCreateRecord(array $data, $row, $record = null): void {}

    protected function makeRecord(array $data): mixed
    {
        $translatableContentDriver = $this->table?->getLivewire()->makeFilamentTranslatableContentDriver();

        if ($translatableContentDriver) {
            return $translatableContentDriver->makeRecord($this->model, $data);
        }

        return (new $this->model)->fill($data);
    }
}
