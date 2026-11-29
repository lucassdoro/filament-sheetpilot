<?php

use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\SampleExcelExport;
use Maatwebsite\Excel\Facades\Excel;

it('downloads the sample data as a spreadsheet', function () {
    Excel::fake();

    ExcelImportAction::make()
        ->sampleExcel(
            sampleData: [
                ['name' => 'Ana', 'email' => 'ana@example.com'],
                ['name' => 'Bia', 'email' => 'bia@example.com'],
            ],
            fileName: 'contacts.xlsx',
        )
        ->downloadSampleExcelFile();

    Excel::assertDownloaded('contacts.xlsx', function (SampleExcelExport $export) {
        return $export->headings() === ['name', 'email']
            && $export->collection()->count() === 2;
    });
});

it('wraps a single sample row in a list', function () {
    $export = new SampleExcelExport([]);

    $action = ExcelImportAction::make();
    $action->setSampleData(['name' => 'Ana']);
    $action->setDefaultExportClass(SampleExcelExport::class);

    Excel::fake();
    $action->downloadSampleExcelFile();

    Excel::assertDownloaded('sample.xlsx', fn (SampleExcelExport $export) => $export->collection()->count() === 1);
});

it('adds the download button as a hint of the upload field', function () {
    $action = ExcelImportAction::make()
        ->sampleExcel([['name' => 'Ana']], sampleButtonLabel: 'Get the template');

    $uploadField = (fn () => $this->getUploadField())->call($action);
    $hintAction = $uploadField->getHintActions()[0];

    expect($hintAction->getLabel())->toBe('Get the template');
});

it('links to a hosted sample file', function () {
    $action = ExcelImportAction::make()->sampleFileExcel('https://example.com/contacts.xlsx');

    $hintAction = (fn () => $this->getSampleExcelButton())->call($action);

    expect($hintAction->getUrl())->toBe('https://example.com/contacts.xlsx');
});

it('lets the download button be customised', function () {
    $action = ExcelImportAction::make()->sampleExcel(
        [['name' => 'Ana']],
        customiseActionUsing: fn ($button) => $button->color('danger'),
    );

    $hintAction = (fn () => $this->getSampleExcelButton())->call($action);

    expect($hintAction->getColor())->toBe('danger');
});
