<?php

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        if ($request->user() && $request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route(config('user.legacy_web_routes', false) && \Illuminate\Support\Facades\Route::has('admin.panel') ? 'admin.panel' : 'user.panel.dashboard', absolute: false));
        }

        return config('user.legacy_web_routes', false)
            ? view('User::Front.auth.verify-email')
            : view('User::standalone.auth', ['mode' => 'verify']);
    }
}
