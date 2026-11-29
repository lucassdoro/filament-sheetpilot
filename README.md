# SheetPilot

[![Tests](https://github.com/lucassdoro/filament-sheetpilot/actions/workflows/tests.yml/badge.svg)](https://github.com/lucassdoro/filament-sheetpilot/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/lucassdoro/filament-sheetpilot.svg)](https://packagist.org/packages/lucassdoro/filament-sheetpilot)

Excel and CSV import action for Filament 4 and 5.

SheetPilot keeps the public API of [`eightynine/filament-excel-import`](https://github.com/eightynine/filament-excel-import), so moving an existing panel over is mostly a namespace change. It runs on Laravel 11, 12 and 13.

```bash
composer require lucassdoro/filament-sheetpilot
```

> **Security:** the default import saves each row with `Model::create()`, using the spreadsheet headers as attributes. A model with `$guarded = []` accepts any column the file brings. Use `$fillable` or `validateUsing()` to control what gets saved. See [Security](#security).

Add the action to the header of a resource's list page:

```php
use LucasDoro\SheetPilot\ExcelImportAction;

protected function getHeaderActions(): array
{
    return [
        ExcelImportAction::make(),
    ];
}
```

Use your own import class when the rows need more than `Model::create()`:

```php
ExcelImportAction::make()
    ->use(ContactsImport::class);
```

## Contents

- [Migrating from eightynine/filament-excel-import](#migrating-from-eightyninefilament-excel-import)
- [Usage](#usage)
- [Optional behavior](#optional-behavior)
- [Errors and transactions](#errors-and-transactions)
- [Testing](#testing)
- [Compatibility](#compatibility)
- [Known limits](#known-limits)
- [Security](#security)

## Migrating from eightynine/filament-excel-import

1. Install SheetPilot next to the old package:

   ```bash
   composer require lucassdoro/filament-sheetpilot
   ```

2. Replace the namespace and the translation keys in your code:

   | Before | After |
   |---|---|
   | `EightyNine\ExcelImport\` | `LucasDoro\SheetPilot\` |
   | `excel-import::excel-import.` | `sheetpilot::sheetpilot.` |
   | `config('excel-import.` | `config('sheetpilot.` |

   ```php
   // Before
   use EightyNine\ExcelImport\ExcelImportAction;

   // After
   use LucasDoro\SheetPilot\ExcelImportAction;
   ```

3. If you published the old config, publish the new one and copy `upload_disk` over:

   ```bash
   php artisan vendor:publish --tag=sheetpilot-config
   ```

   Until you do, SheetPilot keeps reading `excel-import.upload_disk` and logs a warning.

4. Move published translations from `lang/vendor/excel-import/<locale>/excel-import.php` to `lang/vendor/sheetpilot/<locale>/sheetpilot.php`.
5. Delete published stubs in `stubs/filament-excel-import/`.
6. Remove uses of `EightyNine\ExcelImport\Facades\ExcelImportAction` and `EightyNine\ExcelImport\Testing\TestsExcelImportAction`. They did nothing in the original package and have no replacement. See [Testing](#testing) for a test that covers the action.
7. Remove the old package:

   ```bash
   composer remove eightynine/filament-excel-import
   ```

Both packages register a panel plugin with the id `filament-excel-import`, so `filament('filament-excel-import')` keeps working. Do not register both plugins on the same panel.

There is no `filament-excel-import:install` equivalent. SheetPilot has no migration and needs no install step. To create import classes, use `php artisan make:import` from Laravel Excel.

### What is the same and what changed

| Method | Notes |
|---|---|
| `use`, `validateUsing`, `mutateBeforeValidationUsing`, `mutateAfterValidationUsing`, `processCollectionUsing` | Same |
| `beforeImport`, `afterImport`, `additionalData`, `customImportData` | Same |
| `beforeUploadField`, `afterUploadField`, `uploadField`, `acceptedFileTypes`, `storeFiles`, `visibility` | Same |
| `disk` | Same. Without it, the disk comes from `sheetpilot.upload_disk`, then `excel-import.upload_disk`, then the default disk |
| `sampleExcel`, `sampleFileExcel`, `setSampleData`, `setSampleFileName`, `setSampleButtonLabel`, `setDefaultExportClass`, `downloadSampleExcelFile`, `setActionCustomisationClosure` | Same |
| `action` | Only accepts `'importData'`, as before. Other values throw `InvalidArgumentException` |
| `authorizeCreate`, `deleteUploadedFile`, `useTransaction`, `uploadFieldLabel`, `stoppedNotification` | New, opt-in |
| `successNotification`, `successNotificationTitle`, `failureNotification`, `failureNotificationTitle`, `failureNotificationBody` | Filament's own methods, now applied to the import notifications |
| Upload field label | `Spreadsheet` instead of `{Model plural} Excel Data` |
| Validation message | Says that no rows were saved and lists each error once with up to 5 rows |
| Blank rows | Skipped instead of saved or validated |
| File types | Only `.xlsx`, `.xls` and `.csv`, read with the matching reader |
| Success notification | Says how many rows were imported, and warns when the file had none |
| Database error during the default import | Shows a notification instead of an error page |
| `load_stylesheet` config | Removed. SheetPilot ships no CSS |

`DefaultImport`, `EnhancedDefaultImport`, `DefaultRelationshipImport`, `EnhancedDefaultRelationshipImport`, `ValidationImport`, `SampleExcelExport`, `ImportStoppedException`, `ExcelImportPlugin`, `Tables\ExcelImportRelationshipAction` and the `Concerns\*` traits keep their names and public methods.

## Usage

### Validation

The whole file is validated before anything is saved. If a row fails, nothing is imported and the upload field lists each error once, with the spreadsheet rows that have it:

```php
ExcelImportAction::make()
    ->validateUsing([
        'name' => 'required',
        'email' => 'required|email',
    ]);
```

```
No rows were saved. Fix these rows and upload the file again: The name field is required. Row: 3. The email field must be a valid email address. Rows: 7, 9, 12, 15, 18 and 40 more.
```

Change the data before validation, and keep the change for the import by passing `true`:

```php
ExcelImportAction::make()
    ->mutateBeforeValidationUsing(fn (array $data) => [...$data, 'email' => strtolower($data['email'])], true)
    ->validateUsing(['email' => 'email']);
```

Change the data after validation, right before it is saved:

```php
ExcelImportAction::make()
    ->mutateAfterValidationUsing(fn (array $data) => [...$data, 'name' => ucwords($data['name'])]);
```

### Extra data

Merge fixed values into every row:

```php
ExcelImportAction::make()
    ->additionalData(['team_id' => auth()->user()->team_id]);
```

### Custom import classes

Any Laravel Excel import class works. The constructor receives the model class, the extra arguments given to `use()` and the additional data:

```php
ExcelImportAction::make()
    ->use(ContactsImport::class, 'crm')
    ->customImportData(['source' => 'crm']);
```

Extend `EnhancedDefaultImport` to stop an import with a message, check headers and hook into each record:

```php
use Illuminate\Support\Collection;
use LucasDoro\SheetPilot\EnhancedDefaultImport;

class ContactsImport extends EnhancedDefaultImport
{
    protected function beforeCollection(Collection $collection): void
    {
        $this->validateHeaders(['name', 'email'], $collection);
    }

    protected function beforeCreateRecord(array $data, $row): void
    {
        if (Contact::where('email', $data['email'])->exists()) {
            $this->stopImportWithError("{$data['email']} is already registered.");
        }
    }
}
```

`stopImportWithError()`, `stopImportWithWarning()`, `stopImportWithInfo()` and `stopImportWithSuccess()` show a notification of that type and keep the modal open.

Process the rows yourself without a class:

```php
ExcelImportAction::make()
    ->processCollectionUsing(function (string $model, Collection $collection, array $additionalData) {
        foreach ($collection as $row) {
            $model::updateOrCreate(['email' => $row['email']], $row->toArray());
        }

        return $collection;
    });
```

### Hooks and extra fields

```php
use Filament\Forms\Components\Select;

ExcelImportAction::make()
    ->beforeUploadField([
        Select::make('team_id')->options(Team::pluck('name', 'id')),
    ])
    ->beforeImport(function (array $data, $livewire, $action) {
        $action->additionalData(['team_id' => $data['team_id']]);
    })
    ->afterImport(function (array $data, $livewire) {
        // runs after the rows are saved
    });
```

### Upload field

```php
use Filament\Forms\Components\FileUpload;

ExcelImportAction::make()
    ->acceptedFileTypes(['text/csv'])
    ->disk('s3')
    ->visibility('private')
    ->storeFiles(true)
    ->uploadField(fn (FileUpload $upload) => $upload->maxSize(2048));
```

### Labels and notifications

The action is a regular Filament action, so the button and the modal use the usual methods:

```php
ExcelImportAction::make()
    ->label('Import contacts')
    ->icon('heroicon-o-document-arrow-up')
    ->color('primary')
    ->modalHeading('Import contacts')
    ->modalDescription('Upload the spreadsheet exported from the CRM.')
    ->modalSubmitActionLabel('Import')
    ->uploadFieldLabel('Contacts file');
```

Notifications use Filament's notification methods. Set a title, change the whole notification, or pass `null` to send none:

```php
use Filament\Notifications\Notification;

ExcelImportAction::make()
    ->successNotificationTitle('Contacts imported')
    ->successNotification(fn (Notification $notification, ?int $savedRows) => $notification
        ->body("{$savedRows} contacts are ready."))
    ->failureNotificationTitle('Could not import contacts')
    ->failureNotification(fn (Notification $notification, Throwable $exception, ?int $failedRow, ?int $savedRows) => $notification
        ->body("Check row {$failedRow}."))
    ->stoppedNotification(fn (Notification $notification, string $type, string $message) => $notification
        ->title('Import stopped'));
```

`$savedRows` and `$failedRow` are `null` for custom import classes that do not count rows. The stopped notification is the one sent by `stopImportWith*()`.

Every default text comes from the translation files. Publish them to change the wording for the whole app:

```bash
php artisan vendor:publish --tag=sheetpilot-translations
```

### Sample file

Offer a sample spreadsheet built from an array:

```php
ExcelImportAction::make()
    ->sampleExcel(
        sampleData: [
            ['name' => 'Ana', 'email' => 'ana@example.com'],
        ],
        fileName: 'contacts.xlsx',
        sampleButtonLabel: 'Download template',
        customiseActionUsing: fn ($action) => $action->color('gray'),
    );
```

Or link to a file you host:

```php
ExcelImportAction::make()
    ->sampleFileExcel('https://example.com/contacts.xlsx');
```

### Relation managers

```php
use LucasDoro\SheetPilot\Tables\ExcelImportRelationshipAction;

public function table(Table $table): Table
{
    return $table->headerActions([
        ExcelImportRelationshipAction::make(),
    ]);
}
```

Rows are saved through the relationship of the owner record. `BelongsToMany` relationships fill pivot columns from the matching spreadsheet columns.

## Optional behavior

```php
ExcelImportAction::make()
    ->authorizeCreate()
    ->deleteUploadedFile()
    ->useTransaction();
```

- `authorizeCreate()` hides the action, and refuses to run it on the server, when creating is not allowed. Relation managers use their own `canCreate()`, pages use the resource's, and the action stays hidden when neither exists.
- `deleteUploadedFile()` deletes the uploaded spreadsheet after a successful import.
- `useTransaction(?string $connection = null)` wraps the import in a transaction on the model's connection, or on the connection you pass.

`useTransaction()` and `deleteUploadedFile()` throw a `LogicException` when the import class implements `ShouldQueue`, because the transaction would not cover the queued job and the job would read a deleted file.

## Errors and transactions

Laravel Excel already wraps every import in a transaction on the default database connection (`excel.transactions.handler`). With that default, an error or a `stopImportWith*()` call undoes every row saved by the import, including `stopImportWithSuccess()`.

When the default import hits an error, SheetPilot reports the exception, keeps the modal open and shows where it stopped:

```
The import stopped at row 4. No rows were saved.
```

If the transaction handler is disabled, or the model lives on another connection, the rows saved before the error stay in the database and the notification says how many:

```
The import stopped at row 4. 2 rows were saved before the error. Call useTransaction() on the action to save all rows or none.
```

Use `useTransaction()` in that case. Errors from custom import classes show a generic message and are reported as well.

## Testing

Test the action with Livewire like any other Filament action:

```php
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('imports contacts', function () {
    $file = UploadedFile::fake()->createWithContent(
        'contacts.csv',
        "name,email\nAna,ana@example.com\n",
    );

    Livewire::test(ListContacts::class)
        ->callAction('import', data: ['upload' => $file])
        ->assertNotified('Import complete');

    expect(Contact::count())->toBe(1);
});
```

## Compatibility

| | Laravel 11 | Laravel 12 | Laravel 13 |
|---|---|---|---|
| Filament 4 | PHP 8.2 - 8.4 | PHP 8.2 - 8.4 | PHP 8.3 - 8.4 |
| Filament 5 | PHP 8.2 - 8.4 | PHP 8.2 - 8.4 | PHP 8.3 - 8.4 |

Every combination in the table runs in CI.

## Known limits

- The import runs during the request. Large files can hit `max_execution_time` or the memory limit. As a reference, a 5,000-row, 10-column XLSX with validation took about 23 seconds and 122 MB of memory on a laptop with SQLite. For big files, use your own import class with Laravel Excel's `ShouldQueue` and `WithChunkReading`.
- There is no limit on the number of rows.
- Uploading the same file twice saves the rows twice. Use a unique index and `processCollectionUsing()` with `updateOrCreate()` if that matters.
- The default import does not go through the panel's tenancy. In a tenant panel, pass the tenant with `additionalData()`.
- Row numbers in messages assume the header is on the first row.
- Formulas are imported as their text (`=SUM(...)`) and dates as Excel serial numbers. Convert them with `mutateAfterValidationUsing()`.
- `HasManyThrough` relationships save records without linking them to the owner, as in the original package.

## Security

- The default import uses the spreadsheet headers as model attributes. Use `$fillable`, or validate the columns with `validateUsing()`, so a file cannot set columns such as `is_admin`.
- The upload field blocks file paths sent by the browser, and the action only imports a file uploaded in the same request unless `storeFiles(true)` is on.
- The uploaded file stays on the disk unless you use `deleteUploadedFile()` or keep `storeFiles(false)`, the default. Uploads are `public` by default, as in the original package. Pass `visibility('private')` when the disk is public.
- Report security issues by email to the address on the maintainer's GitHub profile instead of opening an issue.

## Credits

The API follows [eightynine/filament-excel-import](https://github.com/eightynine/filament-excel-import) by Eighty Nine, released under the MIT license. SheetPilot is a separate implementation.

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
