<?php

declare(strict_types=1);

namespace Studiobarg\Common\Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * SetLocaleMiddleware
 *
 * Central middleware responsible for:
 * - Reading the {locale} route parameter
 * - Validating against configured supported locales
 * - Setting the application locale
 * - Configuring URL::defaults so route() automatically includes {locale}
 * - Sharing basic RTL/LTR flags with views
 */
final class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): \Symfony\Component\HttpFoundation\Response
    {
        $supported = (array) (config('common.locales.supported') ?: config('locale.supported', ['fa', 'en']));
        $default = (string) (config('common.locales.default') ?: config('locale.default', config('app.locale', 'fa')));
        $rtlLocales = (array) (config('common.locales.rtl') ?: ['fa', 'ar']);

        // Locale must come ONLY from URL prefix `{locale}`
        $locale = (string) $request->route('locale', $default);

        if (! in_array($locale, $supported, true)) {
            abort(404);
        }

        app()->setLocale($locale);

        // Ensure route() and url() automatically inject the current locale parameter
        URL::defaults(['locale' => $locale]);

        // Share basic layout helpers (RTL/LTR) with all views
        $isRtl = in_array($locale, $rtlLocales, true);
        View::share('currentLocale', $locale);
        View::share('isRtl', $isRtl);
        View::share('htmlDir', $isRtl ? 'rtl' : 'ltr');

        return $next($request);
    }
}

