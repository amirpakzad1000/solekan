<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Studiobarg\User\Domain\Services\OtpGeneratorInterface;

/**
 * Infrastructure Service: Random OTP Generator
 * 
 * Generates random 6-digit OTP codes.
 */
final class RandomOtpGenerator implements OtpGeneratorInterface
{
    private const OTP_MIN = 100000;
    private const OTP_MAX = 999999;
    private const EXPIRY_SECONDS = 600; // 10 minutes

    public function generate(): int
    {
        return random_int(self::OTP_MIN, self::OTP_MAX);
    }

    public function getExpiryTime(): int
    {
        return self::EXPIRY_SECONDS;
    }
}

