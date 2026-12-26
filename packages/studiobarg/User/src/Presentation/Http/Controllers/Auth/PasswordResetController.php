<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\User\Application\Services\ResetPasswordWithOtpService;
use Studiobarg\User\Application\Services\SendOtpForPasswordResetService;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Studiobarg\User\Presentation\Http\Requests\Auth\ResetPasswordWithOtpRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\SendOtpForPasswordResetRequest;

/**
 * Password Reset Controller
 *
 * Handles password reset with OTP.
 */
class PasswordResetController extends Controller
{
    public function __construct()
    {
        $guard = (string) config('user.guard', 'web');
        $this->middleware("guest:{$guard}");
    }

    public function showResetForm(): View
    {
        return view('User::Front.auth.reset-password');
    }

    public function sendOtpForReset(
        SendOtpForPasswordResetRequest $request,
        SendOtpForPasswordResetService $sendOtpService
    ): RedirectResponse {
        $method = (string) $request->input('method', 'sms');

        if ($method === 'email') {
            $email = strtolower(trim((string) $request->input('email')));
            $result = $sendOtpService->executeByEmail($email);

            if (!$result['success']) {
                return back()->withErrors(['email' => $result['message']])->withInput();
            }

            session([
                'reset_email'  => $email,
                'reset_method' => 'email',
                'reset_type'   => 'reset_password',
            ]);

            return redirect()->route('password.reset.verify')
                ->with('success', $result['message']);
        }

        $mobile = new Mobile((string) $request->input('mobile'));
        $result = $sendOtpService->execute($mobile);

        if (!$result['success']) {
            return back()->withErrors(['mobile' => $result['message']])->withInput();
        }

        session([
            'reset_mobile' => $mobile->value(),
            'reset_method' => 'sms',
            'reset_type'   => 'reset_password',
        ]);

        return redirect()->route('password.reset.verify')
            ->with('success', $result['message']);
    }

    public function resendOtp(
        Request $request,
        SendOtpForPasswordResetService $sendOtpService
    ): RedirectResponse {
        $method = (string) session('reset_method', 'sms');
        $identifier = $method === 'email' ? session('reset_email') : session('reset_mobile');

        if (!$identifier) {
            return redirect()->route('password.reset.form')
                ->with('error', 'لطفاً ابتدا شماره موبایل یا ایمیل خود را وارد کنید.');
        }

        $result = $method === 'email'
            ? $sendOtpService->executeByEmail((string) $identifier)
            : $sendOtpService->execute(new Mobile((string) $identifier));

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function showOtpVerifyForm(): View|RedirectResponse
    {
        $method = (string) session('reset_method', 'sms');
        $identifier = $method === 'email' ? session('reset_email') : session('reset_mobile');

        if (!$identifier) {
            return redirect()->route('password.reset.form')
                ->with('error', 'لطفاً ابتدا شماره موبایل یا ایمیل خود را وارد کنید.');
        }

        return view('User::Front.auth.verify-otp', [
            'mobile'     => $identifier,
            'type'       => 'reset_password',
            'method'     => $method,
            'action'     => route('password.reset.verify.store'),
            'back_route' => route('password.reset.form'),
        ]);
    }

    public function verifyOtpAndReset(
        ResetPasswordWithOtpRequest $request,
        ResetPasswordWithOtpService $resetPasswordService
    ): RedirectResponse {
        $method = (string) session('reset_method', 'sms');
        $identifier = $method === 'email' ? session('reset_email') : session('reset_mobile');

        if (!$identifier) {
            return redirect()->route('password.reset.index')
                ->with('error', 'لطفاً ابتدا شماره موبایل یا ایمیل خود را وارد کنید.');
        }

        if ($method === 'email') {
            $isValid = OtpService::verify((string) $identifier, (int) $request->input('otp'), 'reset_password');

            if (!$isValid) {
                return back()->withErrors([
                    'otp' => 'کد تایید نامعتبر یا منقضی شده است.',
                ])->withInput();
            }

            $user = User::where('email', $identifier)->first();
            if (!$user) {
                return redirect()->route('password.reset.index')
                    ->with('error', 'کد تایید نامعتبر یا منقضی شده است.');
            }

            $user->password = Hash::make((string) $request->input('password'));
            $user->save();

            Log::info('Password reset successful', [
                'method'  => 'email',
                'user_id' => $user->id,
            ]);

            session()->forget(['reset_email', 'reset_mobile', 'reset_method', 'reset_type']);
            $request->session()->regenerate();

            return redirect()->route('login')
                ->with('success', 'رمز عبور شما با موفقیت تغییر کرد.');
        }

        $normalizedMobile = OtpService::normalizeMobile((string) $identifier);
        $mobileVo = new Mobile($normalizedMobile);

        $result = $resetPasswordService->execute(
            mobile: $mobileVo,
            otp: (string) $request->input('otp'),
            newPassword: (string) $request->input('password')
        );

        if (!$result['success']) {
            return back()->withErrors([
                'otp' => $result['message'],
            ])->withInput();
        }

        session()->forget(['reset_mobile', 'reset_method', 'reset_type']);
        $request->session()->regenerate();

        return redirect()->route('login')
            ->with('success', $result['message']);
    }
}
