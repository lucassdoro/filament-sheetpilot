<?php

namespace LucasDoro\SheetPilot;

use Closure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DefaultImport implements ToCollection, WithHeadingRow
{
    protected array $additionalData = [];

    protected array $customImportData = [];

    protected ?Closure $collectionMethod = null;

    protected ?Closure $afterValidationMutator = null;

    protected int $savedRows = 0;

    protected int $currentRow = 1;

    public function __construct(
        public string $model,
        public array $attributes = [],
    ) {}

    public function setAdditionalData(array $additionalData): void
    {
        $this->additionalData = $additionalData;
    }

    public function setCustomImportData(array $customImportData): void
    {
        $this->customImportData = $customImportData;
    }

    public function setCollectionMethod(Closure $closure): void
    {
        $this->collectionMethod = $closure;
    }

    public function setAfterValidationMutator(Closure $closure): void
    {
        $this->afterValidationMutator = $closure;
    }

    public function hasCollectionMethod(): bool
    {
        return $this->collectionMethod !== null;
    }

    public function savedRows(): int
    {
        return $this->savedRows;
    }

    public function currentRow(): int
    {
        return $this->currentRow;
    }

    public function collection(Collection $collection)
    {
        $this->beforeCollection($collection);

        $collection = $this->collectionMethod
            ? $this->callCollectionMethod($collection)
            : $this->importRows($collection);

        $this->afterCollection($collection);

        return $collection;
    }

    public static function isEmptyRow(Collection $row): bool
    {
        return $row->every(fn ($value) => blank($value));
    }

    protected function importRows(Collection $collection): Collection
    {
        foreach ($collection as $index => $row) {
            $this->currentRow = $index + 2;

            if (static::isEmptyRow($row)) {
                continue;
            }

            $data = $this->prepareRow($row->toArray());

            $this->beforeCreateRecord($data, $row);
            $record = $this->createRecord($data);
            $this->savedRows++;
            $this->recordCreated($data, $row, $record);
        }

        return $collection;
    }

    protected function callCollectionMethod(Collection $collection): mixed
    {
        return call_user_func($this->collectionMethod, ...$this->collectionMethodArguments($collection));
    }

    protected function collectionMethodArguments(Collection $collection): array
    {
        return [$this->model, $collection, $this->additionalData, $this->afterValidationMutator];
    }

    protected function prepareRow(array $data): array
    {
        if (filled($this->additionalData)) {
            $data = array_merge($data, $this->additionalData);
        }

        if ($this->afterValidationMutator) {
            $data = call_user_func($this->afterValidationMutator, $data);
        }

        return $data;
    }

    protected function createRecord(array $data): mixed
    {
        return $this->model::create($data);
    }

    protected function recordCreated(array $data, $row, mixed $record): void
    {
        $this->afterCreateRecord($data, $row);
    }

    protected function beforeCollection(Collection $collection): void {}

    protected function beforeCreateRecord(array $data, $row): void {}

    protected function afterCreateRecord(array $data, $row): void {}

    protected function afterCollection(Collection $collection): void {}
}
