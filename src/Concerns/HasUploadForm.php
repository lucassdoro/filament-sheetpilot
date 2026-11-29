<?php

namespace LucasDoro\SheetPilot\Concerns;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use LucasDoro\SheetPilot\ValidationImport;
use Maatwebsite\Excel\Facades\Excel;

trait HasUploadForm
{
    protected ?array $beforeUploadFieldFormFields = null;

    protected ?array $afterUploadFieldFormFields = null;

    protected ?string $disk = null;

    protected ?Closure $uploadField = null;

    protected ?Closure $afterValidationMutator = null;

    protected ?Closure $beforeValidationMutator = null;

    protected bool $shouldRetainBeforeValidationMutation = false;

    protected string|Closure|null $visibility = 'public';

    protected array $validationRules = [];

    protected bool $validate = false;

    public function mutateBeforeValidationUsing(Closure $closure, $shouldRetainBeforeValidationMutation = false): static
    {
        $this->beforeValidationMutator = $closure;
        $this->shouldRetainBeforeValidationMutation = $shouldRetainBeforeValidationMutation;

        return $this;
    }

    public function mutateAfterValidationUsing(Closure $closure): static
    {
        $this->afterValidationMutator = $closure;

        return $this;
    }

    public function validateUsing(array $rules): static
    {
        $this->validationRules = $rules;
        $this->validate = true;

        return $this;
    }

    public function uploadField(Closure $closure): static
    {
        $this->uploadField = $closure;

        return $this;
    }

    public function beforeUploadField(array $fields): static
    {
        foreach ($fields as $field) {
            $this->addField($field);
        }

        return $this;
    }

    public function afterUploadField(array $fields): static
    {
        foreach ($fields as $field) {
            $this->addField($field, isAfterUpload: true);
        }

        return $this;
    }

    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function visibility(string|Closure|null $visibility): static
    {
        $this->visibility = $visibility;

        return $this;
    }

    public function getUploadDisk(): string
    {
        return $this->disk
            ?? config('sheetpilot.upload_disk')
            ?? config('excel-import.upload_disk')
            ?? config('filesystems.default');
    }

    public function validationRules(): array
    {
        if (! $this->validate) {
            return [];
        }

        return [
            fn (): Closure => function (string $attribute, $value, Closure $fail) {
                Excel::import(
                    new ValidationImport($fail, $this->validationRules, $this->beforeValidationMutator),
                    $value,
                );
            },
        ];
    }

    protected function getDefaultForm(): array
    {
        $uploadField = $this->uploadField
            ? call_user_func($this->uploadField, $this->getUploadField())
            : $this->getUploadField();

        return [
            ...($this->beforeUploadFieldFormFields ?? []),
            $uploadField,
            ...($this->afterUploadFieldFormFields ?? []),
        ];
    }

    protected function getUploadField(): FileUpload
    {
        $fileUpload = FileUpload::make('upload')
            ->acceptedFileTypes($this->acceptedFileTypes)
            ->label(function ($livewire) {
                if (! method_exists($livewire, 'getTable')) {
                    return __('sheetpilot::sheetpilot.excel_data');
                }

                return str($livewire->getTable()->getPluralModelLabel())->title().' '.__('sheetpilot::sheetpilot.excel_data');
            })
            ->default(1)
            ->storeFiles($this->storeFiles)
            ->disk(fn () => $this->getUploadDisk())
            ->visibility($this->visibility)
            ->rules($this->validationRules())
            ->columns()
            ->required();

        if (blank($this->sampleData)) {
            return $fileUpload;
        }

        return $fileUpload->hintAction($this->getSampleExcelButton());
    }

    private function addField(Field $field, bool $isAfterUpload = false): void
    {
        if ($isAfterUpload) {
            $this->afterUploadFieldFormFields[] = $field;

            return;
        }

        $this->beforeUploadFieldFormFields[] = $field;
    }
}
