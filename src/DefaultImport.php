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

    public function collection(Collection $collection)
    {
        $this->beforeCollection($collection);

        if ($this->collectionMethod) {
            $collection = $this->callCollectionMethod($collection);
            $this->afterCollection($collection);

            return $collection;
        }

        foreach ($collection as $row) {
            $data = $this->prepareRow($row->toArray());

            $this->beforeCreateRecord($data, $row);
            $record = $this->createRecord($data);
            $this->savedRows++;
            $this->recordCreated($data, $row, $record);
        }

        $this->afterCollection($collection);

        return $collection;
    }

    protected function callCollectionMethod(Collection $collection): mixed
    {
        return call_user_func(
            $this->collectionMethod,
            $this->model,
            $collection,
            $this->additionalData,
            $this->afterValidationMutator,
        );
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
