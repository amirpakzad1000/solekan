<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Notification\Presentation\Http\Controllers\Tracking\ClickTrackingController;
use Studiobarg\Notification\Presentation\Http\Controllers\Tracking\OpenTrackingController;

/*
|--------------------------------------------------------------------------
| Public marketing-automation tracking endpoints (no auth, no session)
|--------------------------------------------------------------------------
| Recipients click and open these from their mail client or SMS app, so they
| must stay reachable while logged out. The hex constraint rejects junk scans
| before the handler ever touches the database.
*/

$codePattern = '[a-f0-9]{8,64}|[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::get('/t/{trackingCode}', ClickTrackingController::class)
    ->where('trackingCode', $codePattern)
    ->middleware('throttle:60,1')
    ->name('notifications.tracking.click');

Route::get('/p/{trackingCode}.gif', OpenTrackingController::class)
    ->where('trackingCode', $codePattern)
    ->middleware('throttle:60,1')
    ->name('notifications.tracking.open');
