<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetPackageLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->route('locale');
        abort_unless(in_array($locale, (array) config('portfolio.locales', ['fa', 'en']), true), 404);
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
