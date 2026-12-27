<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Team\Presentation\Http\Controllers\Front\TeamController;

Route::prefix('team')
    ->name('team.')
    ->group(function (): void {
        Route::get('/', [TeamController::class, 'index'])->name('index');
        Route::get('/{slug}', [TeamController::class, 'show'])->name('show');
        Route::post('/{slug}/inquiry', [TeamController::class, 'submitInquiry'])
            ->middleware('throttle:team-inquiry')
            ->name('inquiry.submit');
    });
