<?php

use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\ContactResource;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

afterEach(function () {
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
