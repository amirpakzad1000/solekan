<?php

use Studiobarg\Service\Presentation\Http\Controllers\Front\ServiceController;
use Studiobarg\Service\Presentation\Http\Controllers\Front\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])
    ->prefix('services')
    ->name('services.')
    ->group(function () {
        // Feed routes first so they are not matched by {article:slug}
        Route::get('rss.xml', [ServiceController::class, 'rss'])->name('rss');
        Route::get('sitemap.xml', [ServiceController::class, 'sitemap'])->name('sitemap');

        Route::get('/', [ServiceController::class, 'index'])->name('index');

        // Nested service page under category: /services/{category}/{service}
        // Must be BEFORE the single-slug route to avoid matching as category only
        Route::get('/{category}/{service}', [ServiceController::class, 'showNested'])
            ->name('category.service.show');

        // Single slug: resolve as category OR service (fallback)
        Route::get('/{slug}', [ServiceController::class, 'showBySlug'])
            ->name('category.show');
    });

// API routes for services
Route::middleware(['web'])
    ->prefix('api/services')
    ->name('api.services.')
    ->group(function () {
        Route::get('/active', [ServiceController::class, 'active'])->name('active');
        Route::get('/latest', [ServiceController::class, 'latest'])->name('latest');
    });

