# Contributing

Thanks for helping improve SheetPilot. Bug reports, fixes and documentation improvements are all welcome.

## Reporting a bug

Open an issue with the bug report template. Include the PHP, Laravel, Filament and SheetPilot versions, the action configuration and a small spreadsheet that reproduces the problem. Remove any real customer data from the file first.

Security issues follow [SECURITY.md](SECURITY.md) instead.

## Proposing a feature

Open an issue before writing a large change, so we can agree on the API first. SheetPilot keeps the public API of `eightynine/filament-excel-import`, so changes that break it are unlikely to be accepted.

## Development

```bash
git clone https://github.com/lucassdoro/filament-sheetpilot.git
cd filament-sheetpilot
composer install
```

Run the checks before opening a pull request:

```bash
composer test
composer analyse
composer format
```

The tests use an in-memory SQLite database. To run the database tests against MySQL, set `DB_DRIVER=mysql`, `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD`.

To test against Filament 4, require it before running the suite:

```bash
composer require "filament/filament:^4.13" --dev --no-update
composer update
```

## Pull requests

- Create a branch from `main` and keep each pull request focused on one change.
- Add or update tests for every behavior change. Bug fixes need a test that fails without the fix.
- Update the README when the public API changes, and add an entry under the unreleased version in `CHANGELOG.md`.
- Follow the existing code style. `composer format` runs Laravel Pint.
- Write commit messages in the imperative mood, for example "Skip blank rows during validation".

CI runs the suite on every supported PHP, Laravel and Filament combination, plus Pint and Larastan. A pull request is merged once CI is green and the change is reviewed.
