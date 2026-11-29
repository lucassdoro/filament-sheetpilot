<?php

use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Exceptions\ImportStoppedException;
use LucasDoro\SheetPilot\Tests\Fixtures\FailingImport;
use LucasDoro\SheetPilot\Tests\Fixtures\HeaderCheckingImport;
use LucasDoro\SheetPilot\Tests\Fixtures\HookRecordingImport;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\Models\Contact;
use LucasDoro\SheetPilot\Tests\Fixtures\QueuedImport;
use LucasDoro\SheetPilot\Tests\Fixtures\StopAtThirdRowImport;

function rowsWithBrokenThirdRow(): array
{
    return [
        ['name', 'email'],
        ['Ana', 'ana@example.com'],
        ['Bia', 'bia@example.com'],
        ['Caio', ''],
        ['Duda', 'duda@example.com'],
    ];
}

function runImport(array $rows)
{
    return Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet($rows)]);
}

function lastNotification(): Notification
{
    if (class_exists(NotificationMailbox::class)) {
        app(NotificationMailbox::class)->flush();
    }

    $notifications = new Notifications;
    $notifications->mount();

    if (method_exists($notifications, 'pullNotifications')) {
        $notifications->pullNotifications();
    }

    return $notifications->notifications->last();
}

it('turns a stopped import into a notification of the same type and keeps the modal open', function (string $type, string $title) {
    StopAtThirdRowImport::$type = $type;
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(StopAtThirdRowImport::class);

    runImport(contactRows(4))->assertActionMounted('import');

    $notification = lastNotification();

    expect($notification->getTitle())->toBe($title)
        ->and($notification->getBody())->toBe("Stopped with {$type}");
})->with([
    ['error', 'Import failed'],
    ['warning', 'Import warning'],
    ['info', 'Import information'],
    ['success', 'Import complete'],
]);

it('rolls back a stopped import inside the default excel transaction', function () {
    StopAtThirdRowImport::$type = 'success';
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(StopAtThirdRowImport::class);

    runImport(contactRows(4));

    expect(Contact::count())->toBe(0);
});

it('stops when required headers are missing', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(HeaderCheckingImport::class);

    runImport(contactRows(1));

    expect(lastNotification()->getBody())->toBe('Missing required headers: phone. Expected headers: name, email, phone');
});

it('calls the enhanced import hooks in order', function () {
    HookRecordingImport::$calls = [];
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(HookRecordingImport::class);

    runImport(contactRows(2));

    expect(HookRecordingImport::$calls)->toBe([
        'beforeCollection',
        'beforeCreateRecord',
        'afterCreateRecord',
        'beforeCreateRecord',
        'afterCreateRecord',
        'afterCollection',
    ]);
});

it('reports a database error without showing sql and says nothing was saved', function () {
    Exceptions::fake();

    runImport(rowsWithBrokenThirdRow())->assertActionMounted('import');

    Exceptions::assertReported(QueryException::class);

    expect(lastNotification()->getBody())
        ->toBe('The import stopped at row 4. No rows were saved.')
        ->and(Contact::count())->toBe(0);
});

it('counts the rows saved before the error when the excel transaction is off', function () {
    config(['excel.transactions.handler' => 'null']);
    Exceptions::fake();

    runImport(rowsWithBrokenThirdRow());

    expect(lastNotification()->getBody())
        ->toBe('The import stopped at row 4. 2 rows were saved before the error. Call useTransaction() on the action to save all rows or none.')
        ->and(Contact::count())->toBe(2);
});

it('saves no row when useTransaction is on', function () {
    config(['excel.transactions.handler' => 'null']);
    Exceptions::fake();
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->useTransaction();

    runImport(rowsWithBrokenThirdRow());

    expect(lastNotification()->getBody())
        ->toBe('The import stopped at row 4. No rows were saved.')
        ->and(Contact::count())->toBe(0);
});

it('shows a generic message when a custom import class fails', function () {
    Exceptions::fake();
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(FailingImport::class);

    runImport(contactRows(1));

    Exceptions::assertReported(RuntimeException::class);
    expect(lastNotification()->getBody())->toBe('The file could not be imported. The error was reported to the application log.');
});

it('refuses to combine queued imports with useTransaction or deleteUploadedFile', function (string $method) {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->use(QueuedImport::class)->{$method}();

    runImport(contactRows(1));
})->with(['useTransaction', 'deleteUploadedFile'])->throws(LogicException::class);

it('lets validation errors from the import reach the form', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->processCollectionUsing(
        fn () => throw ValidationException::withMessages(['upload' => 'Bad file']),
    );

    runImport(contactRows(1))->assertHasErrors();
});

it('turns a stop thrown by the after import hook into a notification', function () {
    ImportPage::$configureAction = fn (ExcelImportAction $action) => $action->afterImport(
        fn () => throw new ImportStoppedException('Synced with warnings', 'warning'),
    );

    runImport(contactRows(1))->assertActionMounted('import');

    expect(lastNotification()->getBody())->toBe('Synced with warnings')
        ->and(Contact::count())->toBe(1);
});
