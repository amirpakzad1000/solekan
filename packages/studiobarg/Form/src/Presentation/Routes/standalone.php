<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

$locales = (array) config('form.locales', [config('app.locale', 'en')]);
$pattern = implode('|', array_map(static fn ($locale) => preg_quote((string) $locale, '/'), $locales));

Route::middleware('web')->prefix('{locale}')->where(['locale' => $pattern])->group(function (): void {
    require __DIR__ . '/front.php';
});

if (config('form.legacy_routes_enabled', false)) {
    Route::middleware('web')->group(function (): void {
        require __DIR__ . '/web.php';
    });
}
