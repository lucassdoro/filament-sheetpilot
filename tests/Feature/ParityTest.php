<?php

$eightynineApi = json_decode(file_get_contents(__DIR__.'/../Fixtures/eightynine-api.json'), true);

it('keeps every public class, trait and method of eightynine/filament-excel-import', function (string $name, array $definition) {
    $class = 'LucasDoro\\SheetPilot\\'.$name;

    expect($definition['kind'] === 'trait' ? trait_exists($class) : class_exists($class))->toBeTrue("{$class} is missing");

    foreach ($definition['public_methods'] as $method => $parameters) {
        $reflection = new ReflectionMethod($class, $method);

        expect($reflection->isPublic())->toBeTrue("{$class}::{$method}() is not public");

        $actualParameters = array_map(fn (ReflectionParameter $parameter) => $parameter->getName(), $reflection->getParameters());

        expect(array_slice($actualParameters, 0, count($parameters)))
            ->toBe($parameters, "{$class}::{$method}() changed its parameters");
    }
})->with(fn () => collect($eightynineApi)->map(fn ($definition, $name) => [$name, $definition])->all());

it('has the same translation keys in every locale', function (string $locale) {
    $english = require __DIR__.'/../../resources/lang/en/sheetpilot.php';
    $translation = require __DIR__."/../../resources/lang/{$locale}/sheetpilot.php";

    expect(array_keys($translation))->toBe(array_keys($english));
})->with(['pt_BR', 'zh_CN', 'zh_TW']);

it('keeps every translation key of eightynine/filament-excel-import', function () {
    $english = require __DIR__.'/../../resources/lang/en/sheetpilot.php';

    expect(array_keys($english))->toContain(
        'import_action_heading',
        'import_action_description',
        'excel_data',
        'download_sample_excel_file',
        'import_failed',
        'import_warning',
        'import_information',
        'import_success',
        'import_success_message',
        'validation_failed',
        'file_empty_error',
        'header_read_error',
        'missing_headers_error',
    );
});
