<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Seo\Presentation\Http\Controllers\Admin\SeoAdminController;
use Studiobarg\Seo\Presentation\Http\Controllers\SeoController;
use Studiobarg\Seo\Presentation\Http\Controllers\SitemapController;

// Sitemap routes (must be before localized routes to avoid hijacking)
foreach ((array) config('seo.locales', []) as $locale) {
    if (is_string($locale) && preg_match('/^[a-zA-Z0-9_-]{1,10}$/D', $locale)) {
        Route::get("/sitemap-{$locale}.xml", [SitemapController::class, 'locale'])
            ->defaults('locale', $locale)->name("sitemap.{$locale}");
    }
}
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');

$apiPrefix = (string) config('seo.api_prefix', 'api/seo');
if (config('seo.api_enabled', true)) {
Route::prefix($apiPrefix)->middleware(['throttle:seo-api'])->group(function () {
    Route::get('/head', [SeoController::class, 'head'])->name('seo.api.head');
    Route::get('/jsonld', [SeoController::class, 'jsonLd'])->name('seo.api.jsonld');
});

}

if (!config('seo.admin_routes_enabled', false)) {
    return;
}

$adminPrefix = (string) config('seo.route_prefix', 'admin/seo');
$adminMiddleware = array_values(array_unique(array_merge(['web', 'auth'], (array) config('seo.admin_middleware', []))));

Route::prefix($adminPrefix)->middleware($adminMiddleware)->name((string) config('seo.route_name_prefix', 'admin.seo.'))->group(function () {
    Route::get('/', [SeoAdminController::class, 'index'])->name('index');
    Route::get('/create', [SeoAdminController::class, 'create'])->name('create');
    Route::post('/', [SeoAdminController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [SeoAdminController::class, 'edit'])->name('edit');
    Route::put('/{id}', [SeoAdminController::class, 'update'])->name('update');
    Route::delete('/{id}', [SeoAdminController::class, 'destroy'])->name('destroy');
});
