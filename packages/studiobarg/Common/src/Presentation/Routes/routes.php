<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Common\Presentation\Http\Controllers\NotificationController;

// Optional legacy route: session, CSRF and web authentication.
Route::middleware(['web', 'auth:web'])
    ->group(function (): void {
        Route::post('/notifications/mark-as-read', [NotificationController::class, 'markAllAsRead'])
            ->name('notifications.markAllAsRead');
    });

