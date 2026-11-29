<?php

use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Livewire;
use LucasDoro\SheetPilot\ExcelImportAction;
use LucasDoro\SheetPilot\Tests\Fixtures\FailingImport;
use LucasDoro\SheetPilot\Tests\Fixtures\ImportPage;
use LucasDoro\SheetPilot\Tests\Fixtures\StopAtThirdRowImport;

function importWith(Closure $configure, array $rows)
{
    ImportPage::$configureAction = $configure;

    return Livewire::test(ImportPage::class)
        ->callAction('import', data: ['upload' => spreadsheet($rows)]);
}

function sentNotifications(): Collection
{
    if (class_exists(NotificationMailbox::class)) {
        app(NotificationMailbox::class)->flush();
    }

    $notifications = new Notifications;
    $notifications->mount();

    if (method_exists($notifications, 'pullNotifications')) {
        $notifications->pullNotifications();
    }

    return collect($notifications->notifications);
}

it('uses the success notification title set on the action', function () {
    importWith(fn (ExcelImportAction $action) => $action->successNotificationTitle('Contacts imported'), contactRows(2));

    expect(sentNotifications()->last()->getTitle())->toBe('Contacts imported');
});

it('lets the success notification be changed with the saved row count', function () {
    importWith(fn (ExcelImportAction $action) => $action->successNotification(
        fn (Notification $notification, int $savedRows) => $notification->body("{$savedRows} contacts are ready."),
    ), contactRows(3));

    $notification = sentNotifications()->last();

    expect($notification->getTitle())->toBe('Import complete')
        ->and($notification->getBody())->toBe('3 contacts are ready.');
});

it('sends no success notification when it is turned off', function () {
    importWith(fn (ExcelImportAction $action) => $action->successNotification(null), contactRows(1));

    expect(sentNotifications())->toBeEmpty();
});

it('uses the failure notification title and body set on the action', function () {
    Exceptions::fake();

    importWith(fn (ExcelImportAction $action) => $action
        ->use(FailingImport::class)
        ->failureNotificationTitle('Could not import contacts')
        ->failureNotificationBody('Ask the admin to check the log.'), contactRows(1));

    $notification = sentNotifications()->last();

    expect($notification->getTitle())->toBe('Could not import contacts')
        ->and($notification->getBody())->toBe('Ask the admin to check the log.');
});

it('passes the exception and the failed row to the failure notification', function () {
    Exceptions::fake();

    importWith(fn (ExcelImportAction $action) => $action->failureNotification(
        fn (Notification $notification, Throwable $exception, ?int $failedRow) => $notification->body("Row {$failedRow}: ".class_basename($exception)),
    ), [['name', 'email'], ['Ana', 'ana@example.com'], ['Bia', '']]);

    expect(sentNotifications()->last()->getBody())->toBe('Row 3: QueryException');
});

it('lets the stopped notification be changed with its type and message', function () {
    StopAtThirdRowImport::$type = 'warning';

    importWith(fn (ExcelImportAction $action) => $action
        ->use(StopAtThirdRowImport::class)
        ->stoppedNotification(fn (Notification $notification, string $type, string $message) => $notification->title("[{$type}] {$message}")), contactRows(4));

    expect(sentNotifications()->last()->getTitle())->toBe('[warning] Stopped with warning');
});

it('labels the upload field with a short default and accepts a custom label', function (?string $label, string $expected) {
    $action = ExcelImportAction::make()->uploadFieldLabel($label);

    $uploadField = (fn () => $this->getUploadField())->call($action);

    expect($uploadField->getLabel())->toBe($expected);
})->with([
    'default' => [null, 'Spreadsheet'],
    'custom' => ['Contacts file', 'Contacts file'],
]);
