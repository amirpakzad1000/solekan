<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Settings\Presentation\Http\Controllers\SettingsController;

$middleware = array_unique(array_merge(['web', 'auth'], (array) config('settings.admin_middleware', [])));
if (! in_array('settings.access', $middleware, true)) {
    $middleware[] = 'settings.access';
}
$middleware[] = 'throttle:settings-admin';

Route::prefix(config('settings.route_prefix', 'admin/settings'))
    ->name(config('settings.route_name_prefix', 'settings.'))
    ->middleware($middleware)
    ->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/group/{group}', [SettingsController::class, 'updateGroup'])->name('group.update');
        Route::post('/group/{group}/reset', [SettingsController::class, 'resetGroup'])->name('group.reset');
        Route::match(['put', 'patch'], '/{key}', [SettingsController::class, 'update'])->name('update');

        // AJAX API endpoints
        Route::prefix('api')->name('api.')->group(function (): void {
            Route::get('/group/{group}', [SettingsController::class, 'getGroup'])->name('group');
            Route::post('/group/{group}', [SettingsController::class, 'updateGroup'])->name('update-group');
        });
    });
