<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\ContactsImport;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

it('runs the testing example', function () {
    $file = UploadedFile::fake()->createWithContent(
        'contacts.csv',
        "name,email\nAna,ana@example.com\n",
    );

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => $file])
        ->assertNotified('Import complete');

    expect(Contact::count())->toBe(1);
});

it('runs the enhanced import example', function () {
    Contact::create(['name' => 'Ana', 'email' => 'contact2@example.com']);
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(ContactsImport::class);

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(3))])
        ->assertNotified('Import failed');

    expect(Contact::count())->toBe(1);
});

it('runs the collection processing example', function () {
    Contact::create(['name' => 'Old name', 'email' => 'contact1@example.com']);

    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action
        ->processCollectionUsing(function (string $model, Collection $collection, array $additionalData) {
            foreach ($collection as $row) {
                $model::updateOrCreate(['email' => $row['email']], $row->toArray());
            }

            return $collection;
        });

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet(contactRows(2))]);

    expect(Contact::count())->toBe(2)
        ->and(Contact::where('email', 'contact1@example.com')->value('name'))->toBe('Contact 1');
});

it('runs the validation example', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action
        ->mutateBeforeValidationUsing(fn (array $data) => [...$data, 'email' => strtolower($data['email'])], true)
        ->validateUsing(['email' => 'email']);

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet([['name', 'email'], ['Ana', 'ANA@EXAMPLE.COM']])]);

    expect(Contact::value('email'))->toBe('ana@example.com');
});
