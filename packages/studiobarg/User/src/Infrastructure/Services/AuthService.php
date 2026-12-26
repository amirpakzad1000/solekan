<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

class AuthService
{
    /**
     * Authenticate user with identifier and password
     */
    public function authenticate(
        string $identifier,
        string $password,
        string $guard = 'web'
    ): ?User {
        Log::info('AuthService: Authenticating user', [
            'identifier' => $identifier,
            'guard' => $guard,
        ]);

        $user = User::byEmailOrMobileOrUsername($identifier)->first();

        if (!$user) {
            Log::warning('AuthService: User not found');
            return null;
        }

        if (!Hash::check($password, $user->password)) {
            Log::warning('AuthService: Invalid password', [
                'user_id' => $user->id,
            ]);
            return null;
        }

        /**
         * 🔥 ACTUAL LOGIN (CRITICAL)
         */
        Auth::guard($guard)->login($user, true);

        Log::info('AuthService: User logged in successfully', [
            'user_id' => $user->id,
            'guard' => $guard,
        ]);

        return $user;
    }

    /**
     * Login user via OTP
     */
    public function loginViaOtp(
        string $mobile,
        string $otp,
        string $guard = 'web'
    ): ?User {
        if (!OtpService::verify($mobile, (int) $otp, 'login')) {
            return null;
        }

        $user = User::byMobile($mobile)->first();

        if (!$user) {
            return null;
        }

        /**
         * 🔥 ACTUAL LOGIN (CRITICAL)
         */
        Auth::guard($guard)->login($user, true);

        Log::info('AuthService: User logged in via OTP', [
            'user_id' => $user->id,
            'guard' => $guard,
        ]);

        return $user;
    }

    /**
     * Register via mobile
     */
    public function registerViaMobile(Mobile $mobile, string $name): User
    {
        $user = new User([
            'name'     => $name,
            'mobile'   => ltrim($mobile->value(), '0'),
            'email'    => 'temp_' . $mobile->value() . '@temp.com',
            'password' => '',
        ]);
        $user->status = User::STATUS_ACTIVE;
        $user->mobile_verified_at = now();
        $user->save();

        return $user;
    }

    /**
     * Register via email
     */
    public function registerViaEmail(
        Email $email,
        string $name,
        string $password
    ): User {
        $user = new User([
            'name'     => $name,
            'email'    => $email->value(),
            'password' => Hash::make($password),
        ]);
        $user->status = User::STATUS_ACTIVE;
        $user->save();

        return $user;
    }

    /**
     * Register via username
     */
    public function registerViaUsername(
        Username $username,
        string $name,
        string $password
    ): User {
        $user = new User([
            'name'     => $name,
            'username' => $username->value(),
            'email'    => 'temp_' . $username->value() . '@temp.com',
            'password' => Hash::make($password),
        ]);
        $user->status = User::STATUS_ACTIVE;
        $user->save();

        return $user;
    }
}
