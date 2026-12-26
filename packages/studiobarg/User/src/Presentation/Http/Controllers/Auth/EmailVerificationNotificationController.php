<?php

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification to the user.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Ensure user is authenticated
        if (!$user) {
            return back()->with('error', 'برای ارسال مجدد کد تایید، لطفا ابتدا وارد حساب کاربری خود شوید.');
        }

        // If email already verified, redirect to dashboard
        if ($user->hasVerifiedEmail()) {
                return redirect()->intended(route(config('user.legacy_web_routes', false) && \Illuminate\Support\Facades\Route::has('admin.panel') ? 'admin.panel' : 'user.panel.dashboard', absolute: false));
        }

        // Send verification notification
        $user->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
