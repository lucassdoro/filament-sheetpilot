<?php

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

it('lists every invalid row and saves nothing', function (string $extension) {
    $errors = uploadErrors([
        ['name', 'email'],
        ['Ana', 'ana@example.com'],
        ['', 'missing-name@example.com'],
        ['Bia', 'not-an-email'],
    ], $extension);

    expect($errors)
        ->toContain('No rows were saved.')
        ->toContain('Row 3 failed validation: The name field is required.')
        ->toContain('Row 4 failed validation: The email field must be a valid email address.')
        ->not->toContain('Row 2 ');

    expect(Contact::count())->toBe(0);
})->with(['csv', 'xlsx']);

it('lists at most fifty invalid rows', function () {
    $rows = [['name', 'email']];

    for ($index = 1; $index <= 60; $index++) {
        $rows[] = ["Contact {$index}", 'invalid'];
    }

    $errors = uploadErrors($rows);

    expect($errors)
        ->toContain('Row 51 failed validation')
        ->not->toContain('Row 52 failed validation')
        ->toContain('And 10 more rows.');
});

it('counts row numbers as the spreadsheet shows them when a blank row sits in the middle', function () {
    $errors = uploadErrors([
        ['name', 'email'],
        ['Ana', 'ana@example.com'],
        ['', ''],
        ['Bia', 'invalid'],
    ]);

    expect($errors)->toContain('Row 4 failed validation');
});

it('does not render cell content as html', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action
        ->validateUsing(['email' => 'email']);

    Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet([
            ['name', 'email'],
            ['Ana', '<img src=x onerror=alert(1)>'],
        ])])
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('imports nothing and reports success for a file with only the header', function () {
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
