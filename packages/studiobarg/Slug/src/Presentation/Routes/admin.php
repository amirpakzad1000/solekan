<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Slug\Presentation\Http\Controllers\SlugCheckController;

Route::middleware((array) config('slug.admin_middleware', ['web', 'auth', 'admin']))
    ->prefix('admin/slug')
    ->name('admin.slug.')
    ->group(function (): void {
        Route::get('/check', [SlugCheckController::class, '__invoke'])
            ->middleware('throttle:slug-check')
            ->name('check');
    });
