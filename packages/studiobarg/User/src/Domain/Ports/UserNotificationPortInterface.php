<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Ports;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Hexagonal Output Port for user lifecycle notifications (email verification, password reset).
 */
interface UserNotificationPortInterface
{
    public function sendEmailVerification(Authenticatable $user): void;

    public function sendPasswordResetNotification(Authenticatable $user, ?string $token = null): void;
}
