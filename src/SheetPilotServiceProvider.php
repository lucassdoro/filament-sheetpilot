<?php

namespace LucasDoro\SheetPilot;

use Illuminate\Support\Facades\Log;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SheetPilotServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('sheetpilot')
            ->hasConfigFile()
            ->hasTranslations();
    }

    public function packageBooted(): void
    {
        if (blank(config('excel-import.upload_disk')) || filled(config('sheetpilot.upload_disk'))) {
            return;
        }

        Log::warning(
            'SheetPilot is reading "excel-import.upload_disk". Publish the new config with '
            .'`php artisan vendor:publish --tag=sheetpilot-config` and move the value to "sheetpilot.upload_disk".'
        );
    }
}
