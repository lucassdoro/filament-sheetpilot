<?php

namespace LucasDoro\SheetPilot\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Cancel;
use Filament\Support\Exceptions\Halt;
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

    protected Notification|Closure|null $stoppedNotification = null;

    protected bool $isStoppedNotificationDisabled = false;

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
            if (method_exists($livewire, 'canCreate')) {
                return (fn (): bool => $this->canCreate())->call($livewire);
            }

            $resource = method_exists($livewire, 'getResource') ? $livewire::getResource() : null;

            return $resource ? $resource::canCreate() : false;
        });
    }

    public function deleteUploadedFile(bool $condition = true): static
    {
        $this->shouldDeleteUploadedFile = $condition;

        return $this;
    }

    public function stoppedNotification(Notification|Closure|null $notification): static
    {
        $this->stoppedNotification = $notification;
        $this->isStoppedNotificationDisabled = $notification === null;

        return $this;
    }

    // Import notifications are sent by importData() with the row counts their closures expect.
    public function sendSuccessNotification(): static
    {
        return $this;
    }

    public function sendFailureNotification(): static
    {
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
            $this->getCustomModel() ?? (method_exists($livewire, 'getModel') ? $livewire->getModel() : null),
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

            $this->ensureImportCanRun($import, $data['upload']);

            try {
                $this->runImport($import, $data['upload']);
            } catch (ImportStoppedException $exception) {
                $this->notifyImportStopped($exception);
                $this->halt();
            } catch (ValidationException|AuthorizationException|Halt|Cancel $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                report($exception);
                $this->notifyImportFailed($import, $exception);
                $this->halt();
            }

            try {
                if ($this->afterImportClosure) {
                    call_user_func($this->afterImportClosure, $data, $livewire);
                }
            } catch (ImportStoppedException $exception) {
                $this->notifyImportStopped($exception);
                $this->halt();
            }

            if ($this->shouldDeleteUploadedFile) {
                $this->deleteUpload($data['upload']);
            }

            $this->notifyImportFinished($import);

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

    protected function ensureImportCanRun(object $import, mixed $upload): void
    {
        if (! $upload instanceof UploadedFile && ! $this->storeFiles) {
            throw new AuthorizationException('The uploaded file is not a file uploaded in this request.');
        }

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
        $readerType = static::readerTypeFor($upload);

        if (! $readerType) {
            throw new ImportStoppedException(__('sheetpilot::sheetpilot.unsupported_file_type'));
        }

        $disk = $upload instanceof UploadedFile ? null : $this->getUploadDisk();

        Excel::import($import, $upload, $disk, $readerType);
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
        if ($this->isStoppedNotificationDisabled) {
            return;
        }

        [$status, $title] = match ($exception->getType()) {
            'warning' => ['warning', 'import_warning'],
            'info' => ['info', 'import_information'],
            'success' => ['success', 'import_success'],
            default => ['danger', 'import_failed'],
        };

        $notification = $this->makeNotification($status, __("sheetpilot::sheetpilot.{$title}"), $exception->getUserMessage());

        $this->sendNotification($this->stoppedNotification, $notification, [
            'type' => $exception->getType(),
            'message' => $exception->getUserMessage(),
        ]);
    }

    protected function notifyImportFinished(object $import): void
    {
        if ($this->isSuccessNotificationDisabled) {
            return;
        }

        $savedRows = $this->countsRows($import) ? $import->savedRows() : null;

        $notification = $savedRows === 0
            ? $this->makeNotification('warning', __('sheetpilot::sheetpilot.import_warning'), __('sheetpilot::sheetpilot.import_nothing_imported'))
            : $this->makeNotification('success', $this->getSuccessNotificationTitle() ?: __('sheetpilot::sheetpilot.import_success'), $this->describeSuccess($savedRows));

        $this->sendNotification($this->successNotification, $notification, ['savedRows' => $savedRows]);
    }

    protected function describeSuccess(?int $savedRows): string
    {
        if ($savedRows === null) {
            return __('sheetpilot::sheetpilot.import_success_message');
        }

        return trans_choice('sheetpilot::sheetpilot.import_success_count', $savedRows, ['count' => $savedRows]);
    }

    protected function countsRows(object $import): bool
    {
        return $import instanceof DefaultImport && ! $import->hasCollectionMethod();
    }

    protected function notifyImportFailed(object $import, Throwable $exception): void
    {
        if ($this->isFailureNotificationDisabled) {
            return;
        }

        $notification = $this->makeNotification(
            'danger',
            $this->getFailureNotificationTitle() ?: __('sheetpilot::sheetpilot.import_failed'),
            $this->getFailureNotificationBody() ?: $this->describeFailure($import),
        )->persistent();

        $this->sendNotification($this->failureNotification, $notification, [
            'exception' => $exception,
            'failedRow' => $this->countsRows($import) ? $import->currentRow() : null,
            'savedRows' => $this->countsRows($import) ? $import->savedRows() : null,
        ]);
    }

    protected function describeFailure(object $import): string
    {
        if (! $this->countsRows($import)) {
            return __('sheetpilot::sheetpilot.import_error');
        }

        $stoppedAtRow = __('sheetpilot::sheetpilot.import_stopped_at_row', ['row' => $import->currentRow()]);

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

    private function makeNotification(string $status, string $title, string $body): Notification
    {
        return Notification::make()->status($status)->title($title)->body($body);
    }

    private function sendNotification(Notification|Closure|null $customization, Notification $notification, array $injections): void
    {
        $notification = $this->evaluate($customization, ['notification' => $notification, ...$injections]) ?? $notification;

        if (blank($notification->getTitle())) {
            return;
        }

        $notification->send();
    }
}
