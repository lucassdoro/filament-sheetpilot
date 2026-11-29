<?php

use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\TestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(TestCase::class)->in(__DIR__);

uses()->afterEach(function () {
    ImportPage::$configureAction = null;
})->in(__DIR__);

function spreadsheet(array $rows, string $extension = 'csv'): File
{
    $path = tempnam(sys_get_temp_dir(), 'sheetpilot');

    if ($extension === 'csv') {
        $handle = fopen($path, 'w');

        foreach ($rows as $row) {
            fputcsv($handle, $row, escape: '\\');
        }

        fclose($handle);
    } else {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);
        (new Xlsx($spreadsheet))->save($path);
    }

    $file = UploadedFile::fake()->createWithContent("contacts.{$extension}", file_get_contents($path));
    unlink($path);

    return $file;
}

function contactRows(int $count, array $header = ['name', 'email']): array
{
    $rows = [$header];

    for ($index = 1; $index <= $count; $index++) {
        $rows[] = ["Contact {$index}", "contact{$index}@example.com"];
    }

    return $rows;
}
