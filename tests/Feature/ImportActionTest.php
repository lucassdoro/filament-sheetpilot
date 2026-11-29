<?php

use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;
use LucasDoro\SheetPilot\Tests\Fixtures\RecordingImport;

function configureImport(Closure $configure): void
{
    ImportPage::$configureAction = $configure;
}

it('imports every row of a csv file', function () {
    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(3))])
        ->assertHasNoErrors()
        ->assertNotified('Import complete');

    expect(Contact::count())->toBe(3)
        ->and(Contact::first()->email)->toBe('contact1@example.com');
});

it('imports every row of an xlsx file', function () {
    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(3), 'xlsx')])
        ->assertHasNoErrors();

    expect(Contact::pluck('name')->all())->toBe(['Contact 1', 'Contact 2', 'Contact 3']);
});

it('merges additional data into every row', function () {
    configureImport(fn (ExcelImportAction $action) => $action->additionalData(['team_id' => 7]));

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(2))]);

    expect(Contact::pluck('team_id')->all())->toBe([7, 7]);
});

it('applies the after validation mutator before saving', function () {
    configureImport(fn (ExcelImportAction $action) => $action
        ->mutateAfterValidationUsing(fn (array $data) => [...$data, 'name' => strtoupper($data['name'])]));

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(1))]);

    expect(Contact::first()->name)->toBe('CONTACT 1');
});

it('keeps the before validation mutation only when asked to', function (bool $retain, string $expectedName) {
    configureImport(fn (ExcelImportAction $action) => $action
        ->validateUsing(['name' => 'required'])
        ->mutateBeforeValidationUsing(fn (array $data) => [...$data, 'name' => "{$data['name']}!"], $retain));

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(1))]);

    expect(Contact::first()->name)->toBe($expectedName);
})->with([
    'retained' => [true, 'Contact 1!'],
    'not retained' => [false, 'Contact 1'],
]);

it('hands the rows to a custom collection method', function () {
    $received = [];

    configureImport(function (ExcelImportAction $action) use (&$received) {
        return $action
            ->additionalData(['team_id' => 3])
            ->processCollectionUsing(function (string $model, Collection $collection, array $additionalData) use (&$received) {
                $received = [$model, $collection->count(), $additionalData];

                return $collection;
            });
    });

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(2))]);

    expect($received)->toBe([Contact::class, 2, ['team_id' => 3]])
        ->and(Contact::count())->toBe(0);
});

it('uses a custom import class with its attributes and custom data', function () {
    configureImport(fn (ExcelImportAction $action) => $action
        ->use(RecordingImport::class, 'first', 'second')
        ->customImportData(['source' => 'crm']));

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(4))]);

    expect(RecordingImport::$received)->toBe([
        'model' => Contact::class,
        'attributes' => ['first', 'second'],
        'additionalData' => [],
        'customImportData' => ['source' => 'crm'],
        'rows' => 4,
    ]);
});

it('runs the before and after import hooks with the form data', function () {
    $calls = [];

    configureImport(function (ExcelImportAction $action) use (&$calls) {
        return $action
            ->beforeUploadField([TextInput::make('source')])
            ->afterUploadField([TextInput::make('note')])
            ->beforeImport(function (array $data) use (&$calls) {
                $calls[] = ['before', $data['source'], $data['note'], Contact::count()];
            })
            ->afterImport(function (array $data) use (&$calls) {
                $calls[] = ['after', $data['source'], $data['note'], Contact::count()];
            });
    });

    Livewire::test(ImportPage::class)
        ->callAction('import', data: [
            'source' => 'crm',
            'note' => 'november',
            'upload' => spreadsheet(contactRows(2)),
        ]);

    expect($calls)->toBe([
        ['before', 'crm', 'november', 0],
        ['after', 'crm', 'november', 2],
    ]);
});

it('is named import by default', function () {
    expect(ExcelImportAction::getDefaultName())->toBe('import');
});

it('only accepts importData as its action', function () {
    ExcelImportAction::make()->action('somethingElse');
})->throws(InvalidArgumentException::class, 'The import action only accepts "importData" as its action, "somethingElse" given.');

it('resolves the upload disk from the action, the new config, the old config and the default disk', function () {
    config(['filesystems.default' => 'default-disk']);
    expect(ExcelImportAction::make()->getUploadDisk())->toBe('default-disk');

    config(['excel-import.upload_disk' => 'old-disk']);
    expect(ExcelImportAction::make()->getUploadDisk())->toBe('old-disk');

    config(['sheetpilot.upload_disk' => 'new-disk']);
    expect(ExcelImportAction::make()->getUploadDisk())->toBe('new-disk');

    expect(ExcelImportAction::make()->disk('action-disk')->getUploadDisk())->toBe('action-disk');
});

it('says how many rows were imported', function () {
    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(3))])
        ->assertNotified(Notification::make()
            ->success()
            ->title('Import complete')
            ->body('3 rows were imported.'));
});

it('warns when the file has no rows', function () {
    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet([['name', 'email']])])
        ->assertNotified(Notification::make()
            ->warning()
            ->title('Import warning')
            ->body('The file has no rows to import.'));
});

it('skips blank rows when importing', function () {
    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet([['name', 'email'], ['Ana', 'ana@example.com'], ['', ''], ['Bia', 'bia@example.com']])]);

    expect(Contact::count())->toBe(2);
});
