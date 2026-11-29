<?php

namespace LucasDoro\SheetPilot;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ValidationImport implements ToCollection, WithHeadingRow
{
    public const MAX_LISTED_ROWS = 5;

    public function __construct(
        public Closure $fail,
        public array $rules,
        public ?Closure $beforeValidationMutator,
    ) {}

    public function collection(Collection $collection)
    {
        $rowsByMessage = [];

        foreach ($collection as $index => $row) {
            if (DefaultImport::isEmptyRow($row)) {
                continue;
            }

            $data = $row->toArray();

            if ($this->beforeValidationMutator) {
                $data = call_user_func($this->beforeValidationMutator, $data);
            }

            foreach (Validator::make($data, $this->rules)->errors()->all() as $message) {
                $rowsByMessage[$message][] = $index + 2;
            }
        }

        if ($rowsByMessage !== []) {
            call_user_func($this->fail, $this->summarize($rowsByMessage));
        }

        return $collection;
    }

    public function transformErrors(array $errors): string
    {
        return implode("\n", array_merge(...array_values($errors)));
    }

    protected function summarize(array $rowsByMessage): string
    {
        $lines = [__('sheetpilot::sheetpilot.validation_nothing_saved')];

        foreach ($rowsByMessage as $message => $rows) {
            $lines[] = trans_choice('sheetpilot::sheetpilot.validation_failed', count($rows), [
                'message' => $message,
                'rows' => $this->listRows($rows),
            ]);
        }

        return implode(' ', $lines);
    }

    protected function listRows(array $rows): string
    {
        $listedRows = implode(', ', array_slice($rows, 0, self::MAX_LISTED_ROWS));
        $hiddenRows = count($rows) - self::MAX_LISTED_ROWS;

        if ($hiddenRows <= 0) {
            return $listedRows;
        }

        return trans_choice('sheetpilot::sheetpilot.validation_more_rows', $hiddenRows, ['rows' => $listedRows, 'count' => $hiddenRows]);
    }
}
