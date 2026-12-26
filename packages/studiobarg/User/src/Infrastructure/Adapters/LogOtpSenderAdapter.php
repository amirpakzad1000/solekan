<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Adapters;

use Illuminate\Support\Facades\Log;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;

/**
 * Safe standalone fallback adapter when no external SMS/Notification provider is bound.
 * Never logs plaintext OTP codes.
 */
final class LogOtpSenderAdapter implements OtpSenderPortInterface
{
    public function sendOtp(string $recipient, string|int $otp, string $type = 'login'): bool
    {
        Log::warning('OTP delivery unavailable: no sender configured', [
            'recipient_suffix' => substr($recipient, -4),
            'type'             => $type,
        ]);

        return false;
    }
}
