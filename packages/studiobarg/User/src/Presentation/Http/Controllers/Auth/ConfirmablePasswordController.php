<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Studiobarg\User\Infrastructure\Helpers\DashboardRedirectHelper;

final class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        return view('User::Front.auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $guard = 'web';
        $user = $request->user($guard);

        if (!$user) {
            abort(403);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard($guard)->validate([
            'email' => $user->email,
            'password' => $request->input('password'),
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return DashboardRedirectHelper::redirectToDashboard($guard);
    }
}
