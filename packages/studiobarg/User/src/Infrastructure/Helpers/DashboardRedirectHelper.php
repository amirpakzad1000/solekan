<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Helpers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Middleware\EnsureAdmin;

class DashboardRedirectHelper
{
    public static function getDashboardRoute(string $guard = 'web'): string
    {
        $configured = (string) config('user.redirects.admin_home', config('user.redirect_after_login', 'dashboard'));

        if (Route::has($configured)) {
            return $configured;
        }

        if (Route::has('dashboard')) {
            return 'dashboard';
        }

        if (Route::has('user.panel.dashboard')) {
            return 'user.panel.dashboard';
        }

        return 'dashboard';
    }

    public static function redirectToDashboard(string $guard = 'web', ?Authenticatable $user = null): RedirectResponse
    {
        $resolvedUser = $user ?? Auth::guard($guard)->user() ?? Auth::user();

        if (EnsureAdmin::isAuthorized($resolvedUser, $guard)) {
            $adminTarget = (string) config('user.redirects.admin_home', config('user.redirect_after_login', 'dashboard'));

            if (Route::has($adminTarget)) {
                return redirect()->intended(route($adminTarget));
            }

            if (str_starts_with($adminTarget, '/')) {
                return redirect()->intended($adminTarget);
            }

            if (Route::has('dashboard')) {
                return redirect()->intended(route('dashboard'));
            }
        }

        $userTarget = (string) config('user.redirects.user_home', '/');
        if (Route::has($userTarget)) {
            return redirect()->route($userTarget);
        }

        return redirect()->to($userTarget !== '' ? $userTarget : '/');
    }

    public static function getLoginPath(?Request $request = null, string $guard = 'web'): string
    {
        return '/login';
    }
}
