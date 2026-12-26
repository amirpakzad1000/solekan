<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Application\Services\RegisterUserWithEmailService;
use Studiobarg\User\Application\Services\RegisterUserWithMobileService;
use Studiobarg\User\Application\Services\RegisterUserWithUsernameService;
use Studiobarg\User\Application\Services\SendOtpForRegisterService;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Helpers\DashboardRedirectHelper;
use Studiobarg\User\Infrastructure\Services\OtpService;
use Studiobarg\User\Presentation\Http\Requests\Auth\RegisterByEmailRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\RegisterByMobileRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\RegisterByUsernameRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\SendOtpForRegisterRequest;
use Studiobarg\User\Presentation\Http\Requests\Auth\VerifyOtpRequest;

class RegisterUserController extends Controller
{
    public function __construct()
    {
        $guard = (string) config('user.guard', 'web');
        $this->middleware("guest:{$guard}");
    }

    public function showRegisterForm(): View
    {
        abort_unless((bool) config('user.registration_enabled', true), 404);

        return config('user.legacy_web_routes', false)
            ? view('User::Front.auth.register')
            : view('User::standalone.auth', ['mode' => 'register']);
    }

    public function registerByEmail(
        RegisterByEmailRequest $request,
        RegisterUserWithEmailService $registerService,
        AuthManagerInterface $authManager
    ): RedirectResponse {
        abort_unless((bool) config('user.registration_enabled', true), 403);
        abort_unless((bool) config('user.auth_modes.email', true), 404);

        $email = new Email((string) $request->input('email'));
        $result = $registerService->execute(
            email: $email,
            name: (string) $request->input('name'),
            password: (string) $request->input('password')
        );

        if (!$result->success) {
            return back()->withErrors(['email' => $result->message])->withInput();
        }

        $guard = (string) config('user.guard', 'web');
        $authManager->loginById($result->user->id, $guard);
        $request->session()->regenerate();

        if ($request->routeIs('register.store') || $request->is('register')) {
            return redirect()->route('verification.notice');
        }

        return DashboardRedirectHelper::redirectToDashboard($guard)
            ->with('success', $result->message);
    }

    public function registerByUsername(
        RegisterByUsernameRequest $request,
        RegisterUserWithUsernameService $registerService,
        AuthManagerInterface $authManager
    ): RedirectResponse {
        abort_unless((bool) config('user.registration_enabled', true), 403);
        abort_unless((bool) config('user.auth_modes.username', true), 404);

        $username = new Username((string) $request->input('username'));
        $result = $registerService->execute(
            username: $username,
            name: (string) $request->input('name'),
            password: (string) $request->input('password')
        );

        if (!$result->success) {
            return back()->withErrors(['username' => $result->message])->withInput();
        }

        $guard = (string) config('user.guard', 'web');
        $authManager->loginById($result->user->id, $guard);
        $request->session()->regenerate();

        if ($request->routeIs('register.store') || $request->is('register')) {
            return redirect()->route('verification.notice');
        }

        return DashboardRedirectHelper::redirectToDashboard($guard)
            ->with('success', $result->message);
    }

    public function showMobileRegisterForm(): View
    {
        abort_unless((bool) config('user.registration_enabled', true), 404);
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        return view('User::Front.auth.register-mobile');
    }

    public function sendOtpForRegister(SendOtpForRegisterRequest $request, SendOtpForRegisterService $sendOtpService): RedirectResponse
    {
        abort_unless((bool) config('user.registration_enabled', true), 403);
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobile = new Mobile((string) $request->input('mobile'));
        $result = $sendOtpService->execute($mobile);

        if (!$result['success']) {
            return back()->withErrors(['mobile' => $result['message']])->withInput();
        }

        session([
            'register_mobile' => $mobile->value(),
            'register_name'   => $request->input('name'),
            'register_type'   => 'register',
        ]);

        return redirect()->route('register.mobile.verify')->with('success', $result['message']);
    }

    public function showMobileVerifyForm(): View|RedirectResponse
    {
        abort_unless((bool) config('user.registration_enabled', true), 404);
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobile = session('register_mobile');

        if (!$mobile) {
            return redirect()->route('register.mobile.index')
                ->with('error', 'لطفاً ابتدا شماره موبایل خود را وارد کنید.');
        }

        return view('User::Front.auth.verify-otp', [
            'mobile'     => $mobile,
            'type'       => 'register',
            'action'     => route('register.mobile.verify.store'),
            'back_route' => route('register.mobile.index'),
        ]);
    }

    public function verifyOtpAndRegister(
        VerifyOtpRequest $request,
        RegisterUserWithMobileService $registerService,
        AuthManagerInterface $authManager
    ): RedirectResponse {
        abort_unless((bool) config('user.registration_enabled', true), 403);
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $mobile = session('register_mobile') ?? $request->input('mobile');

        if (!$mobile) {
            return redirect()->route('register.mobile.index')
                ->withErrors(['otp' => 'لطفاً ابتدا شماره موبایل خود را وارد کنید.']);
        }

        $name = (string) (session('register_name') ?? $request->input('name', 'کاربر'));
        $result = $registerService->execute(
            mobile: new Mobile(OtpService::normalizeMobile((string) $mobile)),
            otp: (string) $request->input('otp'),
            name: $name
        );

        if (!$result->success) {
            return back()->withErrors(['otp' => $result->message])->withInput();
        }

        session()->forget(['register_mobile', 'register_name', 'register_type']);

        $guard = (string) config('user.guard', 'web');
        $authManager->loginById($result->user->id, $guard);
        $request->session()->regenerate();

        Log::info('User registered via mobile OTP', ['user_id' => $result->user->id]);

        return DashboardRedirectHelper::redirectToDashboard($guard)
            ->with('success', $result->message);
    }

    public function registerByMobile(
        RegisterByMobileRequest $request,
        RegisterUserWithMobileService $registerService,
        AuthManagerInterface $authManager
    ): RedirectResponse {
        abort_unless((bool) config('user.registration_enabled', true), 403);
        abort_unless((bool) config('user.auth_modes.mobile_otp', true), 404);

        $result = $registerService->execute(
            mobile: new Mobile(OtpService::normalizeMobile((string) $request->input('mobile'))),
            otp: (string) $request->input('otp'),
            name: (string) $request->input('name')
        );

        if (!$result->success) {
            return back()->withErrors(['otp' => $result->message])->withInput();
        }

        $guard = (string) config('user.guard', 'web');
        $authManager->loginById($result->user->id, $guard);
        $request->session()->regenerate();

        return DashboardRedirectHelper::redirectToDashboard($guard)
            ->with('success', $result->message);
    }
}
