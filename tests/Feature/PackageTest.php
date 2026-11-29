<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Log;
use LucasDoro\SheetPilot\ExcelImportPlugin;
use LucasDoro\SheetPilot\SheetPilotServiceProvider;

it('registers the plugin under the eightynine id', function () {
    $panel = Panel::make()->id('admin')->default()->plugin(ExcelImportPlugin::make());

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(ExcelImportPlugin::make()->getId())->toBe('filament-excel-import')
        ->and(ExcelImportPlugin::get())->toBeInstanceOf(ExcelImportPlugin::class);
});

it('loads the translations under the sheetpilot namespace', function () {
    expect(__('sheetpilot::sheetpilot.import_action_heading'))->toBe('Import spreadsheet');

    app()->setLocale('pt_BR');

    expect(__('sheetpilot::sheetpilot.import_action_heading'))->toBe('Importar planilha');
});

it('ships the upload disk config', function () {
    expect(config()->has('sheetpilot.upload_disk'))->toBeTrue();
});

it('warns when only the eightynine upload disk is configured', function (?string $oldDisk, ?string $newDisk, bool $warns) {
    Log::spy();
    config(['excel-import.upload_disk' => $oldDisk, 'sheetpilot.upload_disk' => $newDisk]);

    (new SheetPilotServiceProvider(app()))->packageBooted();

    $warns
        ? Log::shouldHaveReceived('warning')->once()
        : Log::shouldNotHaveReceived('warning');
})->with([
    'old only' => ['s3', null, true],
    'both' => ['s3', 'local', false],
    'none' => [null, null, false],
]);
