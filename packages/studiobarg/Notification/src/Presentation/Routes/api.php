<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Notification\Presentation\Http\Controllers\Api\NotificationController;

$apiMiddleware = (array) config('notification.api_middleware', ['web', 'auth']);
if (! array_filter($apiMiddleware, static fn ($value) => $value === 'auth' || (is_string($value) && str_starts_with($value, 'auth:')))) {
    $apiMiddleware[] = 'auth';
}

Route::prefix('api/v1/notifications')
    ->middleware($apiMiddleware)
    ->name('api.notifications.')
    ->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::get('/settings', [NotificationController::class, 'settings'])->name('settings');
        Route::put('/settings', [NotificationController::class, 'updateSettings'])->name('settings.update');
        Route::get('/{id}', [NotificationController::class, 'show'])->name('show');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    });

