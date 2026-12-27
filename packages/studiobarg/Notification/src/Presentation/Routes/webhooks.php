<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Notification\Presentation\Http\Controllers\Api\DeliveryWebhookController;

Route::prefix('api/v1/notifications/webhooks')
    ->middleware(['api', 'throttle:60,1'])
    ->name('api.notifications.webhooks.')
    ->post('/{provider}', DeliveryWebhookController::class)->where('provider', '[A-Za-z0-9_-]+')->name('delivery');
