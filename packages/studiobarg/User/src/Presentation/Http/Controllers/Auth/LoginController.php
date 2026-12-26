<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\User\Application\Services\LoginWithOtpService;
use Studiobarg\User\Application\Services\LoginWithUsernameEmailMobileService;
use Studiobarg\User\Application\Services\SendOtpForLoginService;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Infrastructure\Helpers\DashboardRedirectHelper;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Studiobarg\User\Presentation\Adapters\UserModelResolver;
use Studiobarg\User\Presentation\Http\Requests\Auth\LoginWithUsernameEmailMobileRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\SendOtpRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\VerifyOtpRequest;

class LoginController extends Controller
{
    private const SESSION_LOGIN_MOBILE = 'login_mobile';
    private const SESSION_LOGIN_TYPE = 'login_type';

    public function __construct(
        private readonly UserModelResolver $userModelResolver
    ) {
        $guard = (string) config('user.guard', 'web');
        $this->middleware("guest:{$guard}")->except('logout');
    }

    public function showLoginForm(): View
    {
        return config('user.legacy_web_routes', false)
            ? view('User::Front.auth.login')
            : view('User::standalone.auth', ['mode' => 'login']);
    }

    public function showOtpLoginForm(): View
    {
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        return view('User::Front.auth.login-otp');
    }

    public function showOtpVerifyForm(): View|RedirectResponse
    {
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        return $this->renderOtpForm(
            self::SESSION_LOGIN_MOBILE,
            route('login.otp.verify.store'),
            route('login.otp.index')
        );
    }

    private function renderOtpForm(string $sessionKey, string $action, string $backRoute): View|RedirectResponse
    {
        $mobile = session($sessionKey);

        if (!$mobile) {
            return redirect($backRoute)
                ->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        return view('User::Front.auth.verify-otp', [
            'mobile'     => $mobile,
            'type'       => 'login',
            'action'     => $action,
            'back_route' => $backRoute,
        ]);
    }

    public function login(
        LoginWithUsernameEmailMobileRequest $request,
        LoginWithUsernameEmailMobileService $loginService
    ): RedirectResponse {
        Log::info('Password login attempt', [
            'ip' => $request->ip(),
        ]);

        $guard = (string) config('user.guard', 'web');

        $result = $loginService->execute(
            identifier: (string) $request->input('identifier'),
            password: (string) $request->input('password'),
            guard: $guard,
            remember: $request->boolean('remember')
        );

        return $this->finalizeLogin($result, $request, $request->boolean('remember'));
    }

    public function sendOtpForLogin(
        SendOtpRequest $request,
        SendOtpForLoginService $service
    ): RedirectResponse {
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobileVo = new Mobile((string) $request->input('mobile'));
        $result = $service->execute($mobileVo);

        if (!$result['success']) {
            return back()->withErrors(['mobile' => $result['message']])->withInput();
        }

        session([
            self::SESSION_LOGIN_MOBILE => $mobileVo->value(),
            self::SESSION_LOGIN_TYPE   => 'login',
        ]);

        return redirect()->route('login.otp.verify')
            ->with('success', $result['message']);
    }

    public function verifyOtpAndLogin(
        VerifyOtpRequest $request,
        LoginWithOtpService $service
    ): RedirectResponse {
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobile = session(self::SESSION_LOGIN_MOBILE) ?? $request->input('mobile');

        if (!$mobile) {
            return redirect()->route('login.otp.index')
                ->withErrors(['otp' => 'لطفاً ابتدا شماره موبایل خود را وارد کنید.'])
                ->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        $guard = (string) config('user.guard', 'web');

        $result = $service->execute(
            mobile: OtpService::normalizeMobile((string) $mobile),
            otp: (string) $request->input('otp'),
            guard: $guard,
            remember: false
        );

        return $this->finalizeLogin(
            $result,
            $request,
            false,
            [self::SESSION_LOGIN_MOBILE, self::SESSION_LOGIN_TYPE]
        );
    }

    public function resendOtp(): RedirectResponse
    {
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobile = session(self::SESSION_LOGIN_MOBILE);

        if (!$mobile) {
            return back()->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        $result = app(SendOtpForLoginService::class)
            ->execute(new Mobile((string) $mobile));

        Log::info('OTP resend requested', [
            'mobile'  => OtpService::maskMobile((string) $mobile),
            'success' => $result['success'],
        ]);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $guard = (string) config('user.guard', 'web');
        Auth::guard($guard)->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'خروج با موفقیت انجام شد.');
    }

    private function finalizeLogin(
        array $result,
        Request $request,
        bool $remember,
        array $forgetSessionKeys = []
    ): RedirectResponse {
        if (!$result['success'] || empty($result['user'])) {
            $message = $result['message'] ?? 'اطلاعات ورود نامعتبر است.';
            $errors = ['identifier' => $message];
            if ($request->has('otp')) {
                $errors['otp'] = $message;
            }

            return back()
                ->withErrors($errors)
                ->withInput();
        }

        $user = $result['user'];
        $userModel = $this->userModelResolver->resolveById($user->id ?? $user);

        if (!$userModel) {
            return back()->withErrors(['identifier' => 'اطلاعات ورود نامعتبر است.'])->withInput();
        }

        $guard = (string) config('user.guard', 'web');

        if ($forgetSessionKeys !== []) {
            session()->forget($forgetSessionKeys);
        }

        Auth::guard($guard)->login($userModel, $remember);
        $request->session()->regenerate();

        Log::info('User logged in', [
            'user_id' => $userModel->id,
            'guard'   => $guard,
        ]);

        return DashboardRedirectHelper::redirectToDashboard($guard, $userModel)
            ->with('success', $result['message']);
    }
}
