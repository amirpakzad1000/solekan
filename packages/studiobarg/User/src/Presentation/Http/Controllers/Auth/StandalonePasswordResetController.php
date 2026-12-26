<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class StandalonePasswordResetController
{
    public function requestForm(): View
    {
        return view('User::standalone.auth', ['mode' => 'forgot']);
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($validated);
        return back()->with('status', __('If the account exists, a reset link has been sent.'));
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('User::standalone.auth', ['mode' => 'reset', 'token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $status = Password::reset($validated, static function (UserModel $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __('Invalid or expired reset link.')]);
    }
}
