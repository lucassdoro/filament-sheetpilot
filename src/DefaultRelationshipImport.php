<?php

namespace LucasDoro\SheetPilot;

use Filament\Support\Contracts\TranslatableContentDriver;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class DefaultRelationshipImport extends DefaultImport
{
    private ?array $pivotColumns = null;

    private ?TranslatableContentDriver $translatableContentDriver;

    public function __construct(
        public string $model,
        public array $attributes = [],
        array $additionalData = [],
        public mixed $ownerRecord = null,
        public mixed $relationship = null,
        public ?Table $table = null,
    ) {
        $this->additionalData = $additionalData;
        $this->translatableContentDriver = $table?->getLivewire()->makeFilamentTranslatableContentDriver();
    }

    protected function collectionMethodArguments(Collection $collection): array
    {
        return [...parent::collectionMethodArguments($collection), $this->relationship, $this->table];
    }

    protected function createRecord(array $data): mixed
    {
        [$data, $pivotData] = $this->splitPivotData($data);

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
        $this->afterCreateRecord($this->splitPivotData($data)[0], $row, $record);
    }

    protected function afterCreateRecord(array $data, $row, $record = null): void {}

    protected function makeRecord(array $data): mixed
    {
        if ($this->translatableContentDriver) {
            return $this->translatableContentDriver->makeRecord($this->model, $data);
        }

        return (new $this->model)->fill($data);
    }

    private function splitPivotData(array $data): array
    {
        if (! $this->relationship instanceof BelongsToMany) {
            return [$data, []];
        }

        $this->pivotColumns ??= $this->relationship->getPivotColumns();

        return [Arr::except($data, $this->pivotColumns), Arr::only($data, $this->pivotColumns)];
    }
}
