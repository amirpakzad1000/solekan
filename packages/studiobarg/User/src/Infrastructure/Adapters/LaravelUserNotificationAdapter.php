<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Adapters;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\User\Domain\Ports\UserNotificationPortInterface;

/**
 * Adapter that delegates to Studiobarg\Notification classes when installed,
 * or falls back cleanly to standard Laravel notifications.
 */
final class LaravelUserNotificationAdapter implements UserNotificationPortInterface
{
    public function sendEmailVerification(Authenticatable $user): void
    {
        if (!method_exists($user, 'notify')) {
            return;
        }

        if (config('user.legacy_web_routes', false) && class_exists(\Studiobarg\Notification\Infrastructure\Notifications\VerifyMailNotification::class)) {
            $user->notify(new \Studiobarg\Notification\Infrastructure\Notifications\VerifyMailNotification());

            return;
        }

        $user->notify(new VerifyEmail());
    }

    public function sendPasswordResetNotification(Authenticatable $user, ?string $token = null): void
    {
        if (!method_exists($user, 'notify')) {
            return;
        }

        if (config('user.legacy_web_routes', false) && class_exists(\Studiobarg\Notification\Infrastructure\Notifications\ResetPasswordRequestNotification::class)) {
            $user->notify(new \Studiobarg\Notification\Infrastructure\Notifications\ResetPasswordRequestNotification());

            return;
        }

        if ($token !== null) {
            $user->notify(new ResetPassword($token));
        }
    }
}
