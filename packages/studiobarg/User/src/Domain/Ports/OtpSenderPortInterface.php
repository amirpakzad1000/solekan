<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Ports;

/**
 * Hexagonal Output Port for delivering OTP codes (SMS, Email, Log, etc.).
 */
interface OtpSenderPortInterface
{
    public function sendOtp(string $recipient, string|int $otp, string $type = 'login'): bool;
}
