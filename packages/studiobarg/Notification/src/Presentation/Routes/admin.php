<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Notification\Presentation\Http\Controllers\Admin\NotificationController;
use Studiobarg\Notification\Presentation\Http\Controllers\Admin\TemplateController;

$authorization = (array) config('notification.admin_middleware', ['can:manage notifications']);
$adminMiddleware = array_values(array_unique(array_merge(['web', 'auth'], $authorization ?: ['can:manage notifications'])));

Route::middleware($adminMiddleware)
    ->prefix(config('notification.admin_prefix', 'admin'))
    ->name('admin.')
    ->group(function () {
        Route::prefix('notifications')
            ->name('notifications.')
            ->group(function () {
                Route::get('/', [NotificationController::class, 'index'])->name('index');
                Route::get('/create', [NotificationController::class, 'create'])->name('create');
                Route::post('/', [NotificationController::class, 'store'])->name('store');

                Route::prefix('templates')
                    ->name('templates.')
                    ->group(function () {
                        Route::get('/', [TemplateController::class, 'index'])->name('index');
                        Route::get('/create', [TemplateController::class, 'create'])->name('create');
                        Route::post('/', [TemplateController::class, 'store'])->name('store');
                        Route::get('/{id}/edit', [TemplateController::class, 'edit'])->whereUuid('id')->name('edit');
                        Route::put('/{id}', [TemplateController::class, 'update'])->whereUuid('id')->name('update');
                        Route::delete('/{id}', [TemplateController::class, 'destroy'])->whereUuid('id')->name('destroy');
                    });

                Route::get('/{id}', [NotificationController::class, 'show'])->whereUuid('id')->name('show');
                Route::post('/{id}/retry', [NotificationController::class, 'retry'])->whereUuid('id')->name('retry');
            });
    });
