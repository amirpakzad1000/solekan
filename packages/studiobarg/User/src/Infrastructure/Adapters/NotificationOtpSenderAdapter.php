<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Adapters;

use Illuminate\Support\Facades\Log;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;

/**
 * Adapter delegating OTP delivery to Studiobarg\Notification when bound,
 * falling back safely to LogOtpSenderAdapter semantics if unavailable.
 */
final class NotificationOtpSenderAdapter implements OtpSenderPortInterface
{
    public function __construct(
        private readonly ?object $smsService = null
    ) {
    }

    public function sendOtp(string $recipient, string|int $otp, string $type = 'login'): bool
    {
        if (
            $this->smsService !== null
            && method_exists($this->smsService, 'sendOtp')
        ) {
            return (bool) $this->smsService->sendOtp($recipient, (int) $otp, $type);
        }

        if (
            interface_exists(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class)
            && app()->bound(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class)
        ) {
            $service = app(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class);

            return (bool) $service->sendOtp($recipient, (int) $otp, $type);
        }

        Log::info('OTP dispatch requested via fallback logger', [
            'recipient_suffix' => substr($recipient, -4),
            'type'             => $type,
        ]);

        return true;
    }
}
