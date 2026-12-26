<?php

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Studiobarg\User\Infrastructure\Services\VerifyCodeService;

class VerifyEmailController extends Controller
{
    /**
     * Handle the email verification link.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route(config('user.legacy_web_routes', false) && \Illuminate\Support\Facades\Route::has('admin.panel') ? 'admin.panel' : 'user.panel.dashboard', absolute: false) . '?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route(config('user.legacy_web_routes', false) && \Illuminate\Support\Facades\Route::has('admin.panel') ? 'admin.panel' : 'user.panel.dashboard', absolute: false) . '?verified=1');
    }

    /**
     * Verify email using a custom code.
     */
    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'verify_code' => ['required', 'string'],
        ], [
            'verify_code.required' => 'وارد کردن کد تایید الزامی است.',
        ]);

        $userId = auth()->id();
        $code = $request->input('verify_code');

        if (!VerifyCodeService::check($userId, $code)) {
            return back()->withErrors(['verify_code' => 'کد وارد شده معتبر نمی باشد']);
        }

        auth()->user()->markEmailAsVerified();
        event(new Verified(auth()->user()));

        return redirect()->route('admin.panel')->with('success', 'ایمیل شما با موفقیت تایید شد.');
    }
}
