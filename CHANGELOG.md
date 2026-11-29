# Changelog

All notable changes to this project are documented in this file.

## 1.0.0 - 2026-11-29

First release. Same public API as `eightynine/filament-excel-import` under the `LucasDoro\SheetPilot` namespace, for Filament 4 and 5 on Laravel 11, 12 and 13.

### Added

- `authorizeCreate()` hides the action and blocks it on the server when creating is not allowed, using the relation manager's or the resource's `canCreate()`.
- `deleteUploadedFile()` removes the uploaded spreadsheet after a successful import.
- `useTransaction(?string $connection = null)` wraps the import in a transaction on the model's connection.
- `uploadFieldLabel()` sets the label of the upload field.
- `successNotification()`, `successNotificationTitle()`, `failureNotification()`, `failureNotificationTitle()` and `failureNotificationBody()` change the import notifications. The closures receive `$savedRows`, and the failure one also gets `$exception` and `$failedRow`.
- `stoppedNotification()` changes the notification sent by `stopImportWith*()`, with `$type` and `$message`.
- Portuguese (`pt_BR`) translations.

### Changed from eightynine/filament-excel-import

- An error during the import shows a notification instead of an error page. For the default import it says the row where it stopped; for custom import classes the message is generic. The exception is still reported. Validation, authorization and Filament halt exceptions are not caught.
- The validation message says that no rows were saved and lists each error once, with up to 5 of the rows that have it.
- The upload field is labeled `Spreadsheet` instead of `{Model plural} Excel Data`.
- Blank rows are skipped.
- Only `.xlsx`, `.xls` and `.csv` files are accepted, and each is read with the matching reader.
- The success notification says how many rows were imported, and a file without rows shows a warning.
- The upload disk falls back to `excel-import.upload_disk` when `sheetpilot.upload_disk` is not set.
- The relationship action sends the same notifications as the main action.
- The upload field blocks file paths sent by the browser, and the action only imports files uploaded in the same request unless `storeFiles(true)` is used.
- `action()` throws `InvalidArgumentException` with the value it received.

### Removed from eightynine/filament-excel-import

- The `load_stylesheet` config option. SheetPilot ships no CSS.
- The `filament-excel-import:install` command. There is nothing to install.
- The published stubs.
- `EightyNine\ExcelImport\Facades\ExcelImportAction` and `EightyNine\ExcelImport\Testing\TestsExcelImportAction`, which had no behavior.
