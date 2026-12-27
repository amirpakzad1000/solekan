<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\SeoActionController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\InternalLinkController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\TechnicalCrawlController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\CrawlHistoryController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\SeoMonitorController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\SearchConsoleController;
use Studiobarg\SeoMonitor\Presentation\Http\Controllers\UrlInspectionController;

Route::middleware(array_merge(
    (array) config('seo-monitor.admin_middleware', ['web', 'auth']),
    ['throttle:seo-monitor-admin']
))
    ->prefix((string) config('seo-monitor.route_prefix', 'admin'))
    ->name((string) config('seo-monitor.route_name_prefix', 'admin.'))
    ->group(function (): void {
        Route::prefix('seo-monitor')->name('seo-monitor.')->group(function (): void {
            Route::get('/', [SeoMonitorController::class, 'index'])->name('index');
            Route::get('/search-console', SearchConsoleController::class)->name('search-console');
            Route::get('/url-inspection', [UrlInspectionController::class, 'index'])->name('url-inspection');
            Route::post('/url-inspection', [UrlInspectionController::class, 'inspect'])->name('url-inspection.inspect');
            Route::get('/technical-crawl', TechnicalCrawlController::class)->name('technical-crawl');
            Route::get('/crawl-history', CrawlHistoryController::class)->name('crawl-history');
            Route::get('/internal-links', [InternalLinkController::class, 'index'])->name('internal-links');
            Route::post('/internal-links/scan', [InternalLinkController::class, 'scan'])->name('internal-links.scan');
            Route::get('/actions', [SeoActionController::class, 'index'])->name('actions');
            Route::post('/actions/refresh', [SeoActionController::class, 'refresh'])->name('actions.refresh');
            Route::get('/actions/{action}', [SeoActionController::class, 'show'])->whereUuid('action')->name('actions.show');
            Route::post('/actions/{action}/transition', [SeoActionController::class, 'transition'])->whereUuid('action')->name('actions.transition');
            Route::post('/actions/{action}/review', [SeoActionController::class, 'review'])->whereUuid('action')->name('actions.review');
            Route::get('/alerts', [SeoMonitorController::class, 'alerts'])->name('alerts');
            Route::post('/scan', [SeoMonitorController::class, 'scan'])->name('scan');
            Route::post('/clear-cache', [SeoMonitorController::class, 'clearCache'])->name('clear-cache');
        });
    });
