<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

use Illuminate\Http\JsonResponse;

interface UserLoginServiceInterface
{
    public function loginWithIdentifier(
        string $identifier,
        string $password,
        string $guard = 'web',
        bool $remember = false
    ): array|JsonResponse;

    public function loginWithOtp(
        string $mobile,
        string $otp,
        string $guard = 'web',
        bool $remember = false
    ): array|JsonResponse;

    public function getUserByMobile(string $mobile, string $guard = 'web'): \Illuminate\Contracts\Auth\Authenticatable;
}
