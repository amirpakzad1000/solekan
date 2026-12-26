<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface PasswordResetBrokerInterface
{
    public function sendVerificationCode(string $userId): void;
    public function verifyCode(string $userId, int $code): bool;
}
