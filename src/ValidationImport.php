<?php

namespace LucasDoro\SheetPilot;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ValidationImport implements ToCollection, WithHeadingRow
{
    public const MAX_LISTED_ROWS = 50;

    public function __construct(
        public Closure $fail,
        public array $rules,
        public ?Closure $beforeValidationMutator,
    ) {}

    public function collection(Collection $collection)
    {
        $failedRows = [];

        foreach ($collection as $index => $row) {
            $data = $row->toArray();

            if ($this->beforeValidationMutator) {
                $data = call_user_func($this->beforeValidationMutator, $data);
            }

            $validator = Validator::make($data, $this->rules);

            if ($validator->fails()) {
                $failedRows[] = __('sheetpilot::sheetpilot.validation_failed', [
                    'row' => $index + 2,
                    'messages' => $this->transformErrors($validator->errors()->getMessages()),
                ]);
            }
        }

        if ($failedRows !== []) {
            call_user_func($this->fail, $this->summarize($failedRows));
        }

        return $collection;
    }

    public function transformErrors(array $errors): string
    {
        return implode("\n", array_merge(...array_values($errors)));
    }

    protected function summarize(array $failedRows): string
    {
        $lines = [
            __('sheetpilot::sheetpilot.validation_nothing_saved'),
            ...array_slice($failedRows, 0, self::MAX_LISTED_ROWS),
        ];

        $hiddenRows = count($failedRows) - self::MAX_LISTED_ROWS;

        if ($hiddenRows > 0) {
            $lines[] = trans_choice('sheetpilot::sheetpilot.validation_more_rows', $hiddenRows, ['count' => $hiddenRows]);
        }

        return implode("\n", $lines);
    }
}
