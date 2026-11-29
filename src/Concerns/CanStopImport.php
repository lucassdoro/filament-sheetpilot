<?php

namespace LucasDoro\SheetPilot\Concerns;

use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\Exceptions\ImportStoppedException;

trait CanStopImport
{
    protected function stopImportWithError(string $message): void
    {
        throw new ImportStoppedException($message, 'error');
    }

    protected function stopImportWithWarning(string $message): void
    {
        throw new ImportStoppedException($message, 'warning');
    }

    protected function stopImportWithInfo(string $message): void
    {
        throw new ImportStoppedException($message, 'info');
    }

    protected function stopImportWithSuccess(string $message): void
    {
        throw new ImportStoppedException($message, 'success');
    }

    protected function validateHeaders(array $expectedHeaders, Collection $collection): void
    {
        if ($collection->isEmpty()) {
            $this->stopImportWithError(__('sheetpilot::sheetpilot.file_empty_error'));
        }

        $firstRow = $collection->first();

        if (! $firstRow) {
            $this->stopImportWithError(__('sheetpilot::sheetpilot.header_read_error'));
        }

        $missingHeaders = array_diff($expectedHeaders, array_keys($firstRow->toArray()));

        if ($missingHeaders === []) {
            return;
        }

        $this->stopImportWithError(__('sheetpilot::sheetpilot.missing_headers_error', [
            'missing' => implode(', ', $missingHeaders),
            'expected' => implode(', ', $expectedHeaders),
        ]));
    }

    protected function validateCustomCondition(bool $condition, string $errorMessage): void
    {
        if (! $condition) {
            $this->stopImportWithError($errorMessage);
        }
    }
}
