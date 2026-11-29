<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;

beforeEach(function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action
        ->validateUsing(['name' => 'required', 'email' => 'required|email']);
});

function uploadErrors(array $rows, string $extension = 'csv'): string
{
    $component = Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet($rows, $extension)]);

    return implode("\n", $component->errors()->all());
}

it('groups invalid rows by error and saves nothing', function (string $extension) {
    $errors = uploadErrors([
        ['name', 'email'],
        ['Ana', 'ana@example.com'],
        ['', 'missing-name@example.com'],
        ['Bia', 'not-an-email'],
    ], $extension);

    expect($errors)
        ->toContain('No rows were saved.')
        ->toContain('The name field is required. Row: 3.')
        ->toContain('The email field must be a valid email address. Row: 4.')
        ->not->toContain('2');

    expect(Contact::count())->toBe(0);
})->with(['csv', 'xlsx']);

it('lists the same error once with at most five rows so the summary fits in the modal', function () {
    $rows = [['name', 'email']];

    for ($index = 1; $index <= 60; $index++) {
        $rows[] = ["Contact {$index}", 'invalid'];
    }

    $errors = uploadErrors($rows);

    expect($errors)->toBe(
        'No rows were saved. Fix these rows and upload the file again: '
        .'The email field must be a valid email address. Rows: 2, 3, 4, 5, 6 and 55 more.'
    );
});

it('counts row numbers as the spreadsheet shows them when a blank row sits in the middle', function () {
    $errors = uploadErrors([
        ['name', 'email'],
        ['Ana', 'ana@example.com'],
        ['', ''],
        ['Bia', 'invalid'],
    ]);

    expect($errors)->toContain('Row: 4.');
});

it('imports nothing from a file with only the header', function () {
    expect(uploadErrors([['name', 'email']]))->toBe('')
        ->and(Contact::count())->toBe(0);
});

it('slugs accented headers', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action
        ->mutateAfterValidationUsing(fn (array $data) => ['name' => $data['nome_completo'], 'email' => $data['endereco']]);

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet([
            ['Nome completo', 'Endereço'],
            ['Ana', 'ana@example.com'],
        ])]);

    expect(Contact::first()->only('name', 'email'))->toBe(['name' => 'Ana', 'email' => 'ana@example.com']);
});

it('skips blank rows instead of validating them', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->validateUsing(['name' => 'required']);

    expect(uploadErrors([['name', 'email'], ['Ana', 'ana@example.com'], ['', ''], ['Bia', 'bia@example.com']]))->toBe('')
        ->and(Contact::count())->toBe(2);
});

it('writes the summary in the app language', function () {
    app()->setLocale('pt_BR');

    expect(uploadErrors([['name', 'email'], ['Ana', 'invalid'], ['Bia', 'invalid']]))
        ->toBe('Nenhuma linha foi gravada. Corrija estas linhas e envie o arquivo de novo: The email field must be a valid email address. Linhas: 2, 3.');
});

it('rejects file types other than xlsx, xls and csv', function () {
    expect(ExcelImportAction::readerTypeFor(UploadedFile::fake()->create('contacts.html')))->toBeNull()
        ->and(ExcelImportAction::readerTypeFor(UploadedFile::fake()->create('contacts.ods')))->toBeNull()
        ->and(ExcelImportAction::readerTypeFor('imports/contacts.XLSX'))->toBe('Xlsx')
        ->and(ExcelImportAction::readerTypeFor('imports/contacts.csv'))->toBe('Csv');
});
