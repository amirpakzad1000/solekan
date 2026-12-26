<?php

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Studiobarg\User\Application\Services\PasswordResetService;
use Studiobarg\User\Presentation\Http\Requests\resetPasswordVerifyCodeRequest;
use Studiobarg\User\Presentation\Http\Requests\SendResetPasswordVerifyCodeRequest;

class PasswordResetLinkController extends Controller
{

    public function showVerifyCodeRequestForm(): View
    {
        return view('User::Front.auth.forgot-password');
    }

    public function sendVerifyCodeEmail(SendResetPasswordVerifyCodeRequest $request, PasswordResetService $service): View
    {
        $service->sendVerificationCode($request->string('email'));
        return view('User::Front.auth.enter-verify-code-form');
    }

    public function checkVerifyCode(
        resetPasswordVerifyCodeRequest $request,
        PasswordResetService $service,
        \Studiobarg\User\Application\Contracts\AuthManagerInterface $authManager
    )
    {
        $userDto = $service->verifyCode($request->string('email'), (int) $request->verify_code);

        if ($userDto === null) {
            return back()->withErrors(['verify_code' => 'کد وارد شده معتبر نمی باشد']);
        }
        
        $authManager->loginById($userDto->id, 'web');
        return redirect(route('password.change.form'));
    }
}
