<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use SchilinskiAlexander\MoonShineAnalytics\Http\Controllers\ExportController;

Route::middleware(['web', Authenticate::class])
    ->get(trim((string) config('moonshine.prefix', 'admin'), '/').'/auswertungen/export/{type}', ExportController::class)
    ->whereIn('type', ['orders', 'invoices', 'tax'])
    ->name('moonshine-analytics.export');
