<?php

namespace LucasDoro\SheetPilot\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use LucasDoro\SheetPilot\DefaultImport;
use LucasDoro\SheetPilot\Exceptions\ImportStoppedException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

trait HasExcelImportAction
{
    use BelongsToTable;
    use CanCustomiseActionSetup;
    use HasCustomCollectionMethod;
    use HasFormActionHooks;
    use HasSampleExcelFile;
    use HasUploadForm;

    protected array $importClassAttributes = [];

    protected bool $shouldUseTransaction = false;

    protected ?string $transactionConnection = null;

    protected bool $shouldDeleteUploadedFile = false;

    public static function getDefaultName(): ?string
    {
        return 'import';
    }

    public function use(?string $class = null, ...$attributes): static
    {
        $this->importClass = $class ?: $this->getDefaultImportClass();
        $this->importClassAttributes = $attributes;

        return $this;
    }

    public function action(Closure|string|null $action): static
    {
        if ($action !== 'importData') {
            throw new InvalidArgumentException(sprintf(
                'The import action only accepts "importData" as its action, "%s" given.',
                is_string($action) ? $action : get_debug_type($action),
            ));
        }

        $this->action = $this->importData();

        return $this;
    }

    public function authorizeCreate(): static
    {
        return $this->authorize(function ($livewire): bool {
            if (! method_exists($livewire, 'getResource')) {
                return true;
            }

            return $livewire::getResource()::canCreate();
        });
    }

    public function deleteUploadedFile(bool $condition = true): static
    {
        $this->shouldDeleteUploadedFile = $condition;

        return $this;
    }

    public function useTransaction(?string $connection = null): static
    {
        $this->shouldUseTransaction = true;
        $this->transactionConnection = $connection;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->schema(fn () => $this->getDefaultForm())
            ->modalIcon('heroicon-o-arrow-down-tray')
            ->modalWidth('md')
            ->modalAlignment('center')
            ->modalHeading(fn () => __('sheetpilot::sheetpilot.import_action_heading'))
            ->modalDescription(fn () => __('sheetpilot::sheetpilot.import_action_description'))
            ->modalFooterActionsAlignment('right')
            ->closeModalByClickingAway(false)
            ->action('importData');
    }

    protected function getDefaultImportClass(): string
    {
        return DefaultImport::class;
    }

    protected function makeImportObject($livewire): object
    {
        return new $this->importClass(
            method_exists($livewire, 'getModel') ? $livewire->getModel() : null,
            $this->importClassAttributes,
            $this->additionalData,
        );
    }

    private function importData(): Closure
    {
        return function (array $data, $livewire): bool {
            if ($this->beforeImportClosure) {
                call_user_func($this->beforeImportClosure, $data, $livewire, $this);
            }

            $import = $this->configureImportObject($this->makeImportObject($livewire));

            $this->ensureImportCanRun($import);

            try {
                $this->runImport($import, $data['upload']);
            } catch (ImportStoppedException $exception) {
                $this->notifyImportStopped($exception);
                $this->halt();
            } catch (ValidationException|AuthorizationException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                report($exception);
                $this->notifyImportFailed($import);
                $this->halt();
            }

            if ($this->afterImportClosure) {
                call_user_func($this->afterImportClosure, $data, $livewire);
            }

            if ($this->shouldDeleteUploadedFile) {
                $this->deleteUpload($data['upload']);
            }

            Notification::make()
                ->success()
                ->title(__('sheetpilot::sheetpilot.import_success'))
                ->body(__('sheetpilot::sheetpilot.import_success_message'))
                ->send();

            return true;
        };
    }

    protected function configureImportObject(object $import): object
    {
        if (method_exists($import, 'setAdditionalData')) {
            $import->setAdditionalData($this->additionalData);
        }

        if (method_exists($import, 'setCustomImportData')) {
            $import->setCustomImportData($this->customImportData);
        }

        if (method_exists($import, 'setCollectionMethod') && $this->collectionMethod) {
            $import->setCollectionMethod($this->collectionMethod);
        }

        $afterValidationMutator = $this->shouldRetainBeforeValidationMutation
            ? $this->beforeValidationMutator
            : $this->afterValidationMutator;

        if (method_exists($import, 'setAfterValidationMutator') && $afterValidationMutator) {
            $import->setAfterValidationMutator($afterValidationMutator);
        }

        return $import;
    }

    protected function ensureImportCanRun(object $import): void
    {
        if (! $import instanceof ShouldQueue) {
            return;
        }

        if ($this->shouldUseTransaction) {
            throw new LogicException(sprintf(
                'useTransaction() cannot wrap the queued import [%s]. Remove useTransaction() or the ShouldQueue interface.',
                $import::class,
            ));
        }

        if ($this->shouldDeleteUploadedFile) {
            throw new LogicException(sprintf(
                'deleteUploadedFile() would delete the file before the queued import [%s] reads it. Remove deleteUploadedFile() or the ShouldQueue interface.',
                $import::class,
            ));
        }
    }

    protected function runImport(object $import, mixed $upload): void
    {
        if (! $this->shouldUseTransaction) {
            $this->importFile($import, $upload);

            return;
        }

        DB::connection($this->getTransactionConnection($import))
            ->transaction(fn () => $this->importFile($import, $upload));
    }

    protected function importFile(object $import, mixed $upload): void
    {
        if ($upload instanceof UploadedFile) {
            Excel::import($import, $upload);

            return;
        }

        Excel::import($import, $upload, $this->getUploadDisk());
    }

    protected function deleteUpload(mixed $upload): void
    {
        if ($upload instanceof UploadedFile) {
            File::delete($upload->getRealPath());

            return;
        }

        Storage::disk($this->getUploadDisk())->delete($upload);
    }

    protected function getTransactionConnection(object $import): ?string
    {
        if ($this->transactionConnection) {
            return $this->transactionConnection;
        }

        $model = $import->model ?? null;

        if (is_string($model) && is_subclass_of($model, Model::class)) {
            return (new $model)->getConnectionName();
        }

        return null;
    }

    protected function notifyImportStopped(ImportStoppedException $exception): void
    {
        [$status, $title] = match ($exception->getType()) {
            'warning' => ['warning', 'import_warning'],
            'info' => ['info', 'import_information'],
            'success' => ['success', 'import_success'],
            default => ['danger', 'import_failed'],
        };

        Notification::make()
            ->status($status)
            ->title(__("sheetpilot::sheetpilot.{$title}"))
            ->body($exception->getUserMessage())
            ->send();
    }

    protected function notifyImportFailed(object $import): void
    {
        Notification::make()
            ->danger()
            ->title(__('sheetpilot::sheetpilot.import_failed'))
            ->body($this->describeFailure($import))
            ->persistent()
            ->send();
    }

    protected function describeFailure(object $import): string
    {
        if (! $import instanceof DefaultImport || $import->hasCollectionMethod()) {
            return __('sheetpilot::sheetpilot.import_error');
        }

        $stoppedAtRow = __('sheetpilot::sheetpilot.import_stopped_at_row', ['row' => $import->savedRows() + 2]);

        if ($this->importWasRolledBack($import)) {
            return $stoppedAtRow.' '.__('sheetpilot::sheetpilot.import_rolled_back');
        }

        $savedRows = trans_choice('sheetpilot::sheetpilot.import_saved_rows', $import->savedRows(), ['count' => $import->savedRows()]);

        return $stoppedAtRow.' '.$savedRows.' '.__('sheetpilot::sheetpilot.use_transaction_hint');
    }

    protected function importWasRolledBack(object $import): bool
    {
        if ($this->shouldUseTransaction) {
            return true;
        }

        if (config('excel.transactions.handler') !== 'db') {
            return false;
        }

        $excelConnection = config('excel.transactions.db.connection') ?? config('database.default');
        $modelConnection = $this->getTransactionConnection($import) ?? config('database.default');

        return $excelConnection === $modelConnection;
    }
}
