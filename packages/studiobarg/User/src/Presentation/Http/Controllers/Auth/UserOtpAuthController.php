<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;
use Studiobarg\User\Infrastructure\Helpers\DashboardRedirectHelper;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Studiobarg\User\Infrastructure\Services\OtpService;

class UserOtpAuthController extends Controller
{
    public function __construct(
        private readonly ?OtpSenderPortInterface $otpSender = null
    ) {
        $this->middleware('guest:' . (string) config('user.guard', 'web'));
    }

    public function sendLoginOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
        ], [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex'    => 'فرمت شماره موبایل صحیح نیست.',
        ]);

        $mobile = OtpService::normalizeMobile((string) $request->input('mobile'));
        $rateLimitKey = 'otp_rate_limit_' . $mobile;
        $attempts = (int) cache()->get($rateLimitKey, 0);

        if ($attempts >= 3) {
            return back()->withErrors([
                'mobile' => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً ۱۰ دقیقه صبر کنید.',
            ])->withInput();
        }

        cache()->put($rateLimitKey, $attempts + 1, 600);

        $user = User::where('mobile', $mobile)->first();
        if ($user) {
            $otp = OtpService::generate();
            OtpService::store($mobile, $otp, 'login');

            $sender = $this->otpSender ?? app(OtpSenderPortInterface::class);
            $sender->sendOtp($mobile, $otp, 'login');

            Log::info('User login OTP dispatched', [
                'user_id' => $user->id,
                'mobile'  => OtpService::maskMobile($mobile),
            ]);
        }

        session([
            'login_mobile' => $mobile,
            'login_guard'  => (string) config('user.guard', 'web'),
        ]);

        return redirect()->route('login.otp.verify')
            ->with('success', 'در صورت معتبر بودن اطلاعات، کد تایید ارسال خواهد شد.');
    }

    public function showLoginVerifyForm(): View|RedirectResponse
    {
        if (!session('login_mobile')) {
            return redirect()->route('login')
                ->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        return view('User::Front.auth.verify-otp-login', [
            'mobile' => session('login_mobile'),
        ]);
    }

    public function verifyLoginOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => explode('|', OtpService::getValidationRule()),
        ]);

        $mobile = session('login_mobile');
        if (!$mobile) {
            return redirect()->route('login')
                ->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        $mobile = OtpService::normalizeMobile((string) $mobile);
        $otp = (int) $request->input('otp');

        if (!OtpService::verify($mobile, $otp, 'login')) {
            return back()->withErrors([
                'otp' => 'کد تایید نامعتبر یا منقضی شده است.',
            ])->withInput();
        }

        $user = User::where('mobile', $mobile)->first();
        if (!$user) {
            return back()->withErrors([
                'otp' => 'کد تایید نامعتبر یا منقضی شده است.',
            ])->withInput();
        }

        session()->forget(['login_mobile', 'login_guard']);

        $guard = (string) config('user.guard', 'web');
        Auth::guard($guard)->login($user);
        $request->session()->regenerate();

        Log::info('User logged in via OTP', [
            'user_id' => $user->id,
            'guard'   => $guard,
        ]);

        return DashboardRedirectHelper::redirectToDashboard($guard, $user)
            ->with('success', 'ورود با موفقیت انجام شد.');
    }
}
