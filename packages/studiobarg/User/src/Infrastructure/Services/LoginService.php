<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Studiobarg\User\Application\Contracts\UserLoginServiceInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

class LoginService implements UserLoginServiceInterface
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Login with identifier (email/mobile/username) and password
     */
    public function loginWithIdentifier(
        string $identifier,
        string $password,
        string $guard = 'web',
        bool $remember = false
    ): array|JsonResponse {
        $user = $this->authService->authenticate($identifier, $password, $guard);

        if (!$user) {
            return $this->response(false, null, 'اطلاعات ورود نامعتبر است.');
        }

        if (!$user->isActive()) {
            return $this->response(false, null, 'حساب کاربری شما غیرفعال است.');
        }

        Auth::guard($guard)->login($user, $remember);

        return $this->response(true, $user, 'ورود با موفقیت انجام شد.');
    }

    /**
     * Login with OTP
     */
    public function loginWithOtp(
        string $mobile,
        string $otp,
        string $guard = 'web',
        bool $remember = false
    ): array|JsonResponse {
        $user = $this->authService->loginViaOtp($mobile, $otp, $guard);

        if (!$user) {
            return $this->response(false, null, 'کد تایید نامعتبر یا منقضی شده است.');
        }

        if (!$user->isActive()) {
            return $this->response(false, null, 'حساب کاربری شما غیرفعال است.');
        }

        if (!$user->isMobileVerified()) {
            $user->updateQuietly(['mobile_verified_at' => now()]);
        }

        Auth::guard($guard)->login($user, $remember);

        return $this->response(true, $user, 'ورود با موفقیت انجام شد.');
    }

    /**
     * Get user by mobile
     */
    public function getUserByMobile(string $mobile, string $guard = 'web'): \Illuminate\Contracts\Auth\Authenticatable
    {
        return Auth::guard($guard)->getProvider()->retrieveByCredentials(['mobile' => $mobile]);
    }

    /**
     * Standard response structure
     */
    private function response(bool $success, ?User $user, string $message): array|JsonResponse
    {
        return [
            'success' => $success,
            'user' => $user,
            'message' => $message,
        ];
    }
}
