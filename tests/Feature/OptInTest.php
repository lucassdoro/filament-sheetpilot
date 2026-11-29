<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LucasDoro\SheetPilot\DefaultImport;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\ContactResource;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Team;
use LucasDoro\SheetPilot\Tests\Fixtures\RelationImportPage;

afterEach(function () {
    RelationImportPage::$allowCreate = true;
    RelationImportPage::$authorizeCreate = false;
    ImportPage::$resource = null;
    ContactResource::$canCreate = true;
});

it('hides the action and refuses to run it when the resource cannot create records', function () {
    ImportPage::$resource = ContactResource::class;
    ContactResource::$canCreate = false;
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->authorizeCreate();

    $component = Livewire::test(ImportPage::class)
        ->assertActionHidden('import')
        ->call('mountAction', 'import');

    expect($component->get('mountedActions'))->toBe([]);
});

it('keeps the action available when the resource can create records', function () {
    ImportPage::$resource = ContactResource::class;
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->authorizeCreate();

    Livewire::test(ImportPage::class)
        ->assertActionVisible('import')
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(2))]);

    expect(Contact::count())->toBe(2);
});

it('deletes the uploaded file after a successful import', function (bool $delete) {
    $uploadedPath = null;

    ImportPage::$configureAction = function (ExcelImportAction $action) use (&$uploadedPath, $delete) {
        return $action
            ->deleteUploadedFile($delete)
            ->beforeImport(function (array $data) use (&$uploadedPath) {
                $uploadedPath = $data['upload']->getRealPath();
            });
    };

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(1))]);

    expect(file_exists($uploadedPath))->toBe(! $delete);
})->with([
    'enabled' => true,
    'disabled' => false,
]);

it('imports and deletes a stored upload', function () {
    Storage::fake('local');
    Storage::disk('local')->put('imports/contacts.csv', "name,email\nAna,ana@example.com\n");

    $action = ExcelImportAction::make()->storeFiles(true)->disk('local')->deleteUploadedFile();
    $import = new DefaultImport(Contact::class);

    (fn () => $this->runImport($import, 'imports/contacts.csv'))->call($action);
    (fn () => $this->deleteUpload('imports/contacts.csv'))->call($action);

    expect(Contact::count())->toBe(1);
    Storage::disk('local')->assertMissing('imports/contacts.csv');
});

it('refuses a file path sent by the browser when files are not stored', function () {
    $action = ExcelImportAction::make();

    (fn () => $this->ensureImportCanRun(new DefaultImport(Contact::class), 'other-user/contacts.csv'))->call($action);
})->throws(AuthorizationException::class);

it('blocks tampered file paths in the upload field', function () {
    $uploadField = (fn () => $this->getUploadField())->call(ExcelImportAction::make()->storeFiles(true));

    expect($uploadField->shouldPreventFilePathTampering())->toBeTrue();
});

it('checks the relation manager before importing through a relationship', function (bool $allowed) {
    RelationImportPage::$authorizeCreate = true;
    RelationImportPage::$allowCreate = $allowed;

    $component = Livewire::test(RelationImportPage::class, ['team' => Team::create(['name' => 'Sales'])]);

    $allowed ? $component->assertActionVisible('import') : $component->assertActionHidden('import');
})->with(['allowed' => true, 'denied' => false]);

it('hides the action when there is nothing to check authorization against', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->authorizeCreate();

    Livewire::test(ImportPage::class)->assertActionHidden('import');
});
