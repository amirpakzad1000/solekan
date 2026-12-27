<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;

final class SendOtpSmsJob implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string|object $mobile,
        public readonly int $otp,
        public readonly string $type
    ) {
        $this->afterCommit = true;
    }

    public function handle(SmsServiceInterface $smsService): void
    {
        $mobileValue = is_object($this->mobile) && method_exists($this->mobile, 'value')
            ? (string) $this->mobile->value()
            : (string) $this->mobile;

        $message = "کد تأیید شما: {$this->otp}";
        
        if (! $smsService->send($mobileValue, $message)) {
            throw new \RuntimeException('OTP SMS delivery failed.');
        }
    }
}
