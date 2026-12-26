<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\UserService;
use Studiobarg\User\Presentation\Http\Requests\changePasswordRequest;

class NewPasswordController extends Controller
{
    public function showResetForm(Request $request, ?string $token = null): View
    {
        return view('User::Front.auth.reset-password')->with([
            'token'   => $token,
            'request' => $request->email,
        ]);
    }

    public function reset(changePasswordRequest $request): RedirectResponse
    {
        UserService::changePassword(auth()->user(), $request->password);
        $request->session()->regenerate();

        return redirect('/');
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password'       => Hash::make((string) $request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $request->session()->regenerate();

            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
