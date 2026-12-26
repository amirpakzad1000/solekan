<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Studiobarg\User\Infrastructure\Helpers\DashboardRedirectHelper;
use Studiobarg\User\Presentation\Http\Requests\Auth\LoginRequest;

final class AuthenticatedSessionController extends Controller
{
    /**
     * Show login page
     */
    public function create(): View
    {
        return view('User::Front.auth.login');
    }

    /**
     * Handle authentication request (production‑safe)
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Authenticates user via LoginRequest::authenticate()
        $request->authenticate();

        $guard = 'web';
        $remember = $request->boolean('remember');

        $user = Auth::guard($guard)->user();

        if ($user === null) {
            return back()
                ->withErrors(['login' => __('auth.failed')])
                ->withInput();
        }

        /*
         |--------------------------------------------------------------
         | Prevent session fixation
         | Laravel recommends regenerating the session ID
         | immediately after authentication.
         |--------------------------------------------------------------
         */
        $request->session()->regenerate();

        /*
         |--------------------------------------------------------------
         | Ensure authentication state is preserved after regeneration
         | (critical for multi‑guard / subdomain setups)
         |--------------------------------------------------------------
         */
        Auth::guard($guard)->login($user, $remember);

        if (! Auth::guard($guard)->check()) {
            return back()
                ->withErrors(['login' => __('auth.failed')])
                ->withInput();
        }

        return DashboardRedirectHelper::redirectToDashboard($guard, $user)
            ->with('success', __('auth.login_success'));
    }

    /**
     * Logout user safely
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
