<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Tag\Presentation\Http\Controllers\AdminTagController;

Route::middleware((array) config('tag.admin_middleware', ['web', 'auth']))
    ->prefix((string) config('tag.route_prefix', 'admin'))
    ->name((string) config('tag.route_name_prefix', 'admin.'))
    ->group(function (): void {
        Route::post('tags/quick-store', [AdminTagController::class, 'quickStore'])
            ->middleware('throttle:tag-quick-store')
            ->name('tags.quick-store');

        Route::resource('tags', AdminTagController::class)
            ->parameters(['tags' => 'id'])
            ->except(['show']);
    });
