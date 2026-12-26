<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Common\Infrastructure\Http\Middleware\SetLocaleMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

final class SetLocaleMiddlewareTest extends TestCase
{
    #[Test]
    public function it_sets_valid_locale_and_shares_view_variables(): void
    {
        config()->set('common.locales.supported', ['fa', 'en']);
        config()->set('common.locales.default', 'fa');
        config()->set('common.locales.rtl', ['fa', 'ar']);

        $middleware = new SetLocaleMiddleware();

        $request = Request::create('/fa/test');
        $request->setRouteResolver(function () {
            $route = Route::get('/{locale}/test', fn () => 'ok');
            $route->bind(request());
            $route->setParameter('locale', 'fa');
            return $route;
        });

        $response = $middleware->handle($request, function ($req) {
            return response('OK', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('fa', app()->getLocale());
        $this->assertTrue(view()->shared('isRtl'));
        $this->assertSame('fa', view()->shared('currentLocale'));
        $this->assertSame('rtl', view()->shared('htmlDir'));
    }

    #[Test]
    public function it_sets_ltr_flags_for_english_locale(): void
    {
        config()->set('common.locales.supported', ['fa', 'en']);
        config()->set('common.locales.default', 'fa');
        config()->set('common.locales.rtl', ['fa', 'ar']);

        $middleware = new SetLocaleMiddleware();

        $request = Request::create('/en/test');
        $request->setRouteResolver(function () {
            $route = Route::get('/{locale}/test', fn () => 'ok');
            $route->bind(request());
            $route->setParameter('locale', 'en');
            return $route;
        });

        $response = $middleware->handle($request, function ($req) {
            return response('OK', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('en', app()->getLocale());
        $this->assertFalse(view()->shared('isRtl'));
        $this->assertSame('en', view()->shared('currentLocale'));
        $this->assertSame('ltr', view()->shared('htmlDir'));
    }

    #[Test]
    public function it_supports_custom_rtl_locale_configuration_override(): void
    {
        // Custom override: add Arabic as supported and RTL
        config()->set('common.locales.supported', ['fa', 'en', 'ar']);
        config()->set('common.locales.rtl', ['fa', 'ar']);

        $middleware = new SetLocaleMiddleware();

        $request = Request::create('/ar/test');
        $request->setRouteResolver(function () {
            $route = Route::get('/{locale}/test', fn () => 'ok');
            $route->bind(request());
            $route->setParameter('locale', 'ar');
            return $route;
        });

        $response = $middleware->handle($request, function ($req) {
            return response('OK', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ar', app()->getLocale());
        $this->assertTrue(view()->shared('isRtl'));
        $this->assertSame('ar', view()->shared('currentLocale'));
        $this->assertSame('rtl', view()->shared('htmlDir'));
    }

    #[Test]
    public function it_falls_back_to_legacy_locale_config_if_common_locales_not_set(): void
    {
        config()->set('common.locales.supported', null);
        config()->set('locale.supported', ['fa', 'de']);

        $middleware = new SetLocaleMiddleware();

        $request = Request::create('/de/test');
        $request->setRouteResolver(function () {
            $route = Route::get('/{locale}/test', fn () => 'ok');
            $route->bind(request());
            $route->setParameter('locale', 'de');
            return $route;
        });

        $response = $middleware->handle($request, function ($req) {
            return response('OK', 200);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('de', app()->getLocale());
        $this->assertFalse(view()->shared('isRtl'));
        $this->assertSame('ltr', view()->shared('htmlDir'));
    }

    #[Test]
    public function it_aborts_with_404_for_unsupported_locale(): void
    {
        $this->expectException(NotFoundHttpException::class);

        config()->set('common.locales.supported', ['fa', 'en']);

        $middleware = new SetLocaleMiddleware();

        $request = Request::create('/es/test');
        $request->setRouteResolver(function () {
            $route = Route::get('/{locale}/test', fn () => 'ok');
            $route->bind(request());
            $route->setParameter('locale', 'es');
            return $route;
        });

        $middleware->handle($request, function ($req) {
            return response('OK', 200);
        });
    }
}
