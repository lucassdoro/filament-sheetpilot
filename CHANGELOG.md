# Changelog

All notable changes to this project are documented in this file.

## 1.0.0 - Unreleased

First release. Same public API as `eightynine/filament-excel-import` under the `LucasDoro\SheetPilot` namespace, for Filament 4 and 5 on Laravel 11, 12 and 13.

### Added

- `authorizeCreate()` hides the action and blocks it on the server when the resource's `canCreate()` returns false.
- `deleteUploadedFile()` removes the uploaded spreadsheet after a successful import.
- `useTransaction(?string $connection = null)` wraps the import in a transaction on the model's connection.
- Portuguese (`pt_BR`) translations.

### Changed from eightynine/filament-excel-import

- A database error during the default import shows a notification with the row where it stopped instead of an error page. The exception is still reported.
- The validation message says that no rows were saved and lists at most 50 invalid rows.
- The upload disk falls back to `excel-import.upload_disk` when `sheetpilot.upload_disk` is not set.
- The relationship action sends the same notifications as the main action.
- `action()` throws `InvalidArgumentException` with the value it received.
