<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use DateTimeImmutable;
use DateTimeInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;

/**
 * Domain Event: OtpRequested
 * 
 * Fired when an OTP code is requested. Triggers an asynchronous queued job
 * to dispatch the SMS via external gateway without blocking the HTTP thread.
 */
final class OtpRequested
{
    public function __construct(
        public readonly Mobile $mobile,
        public readonly int|string $otp,
        public readonly string $type,
        public readonly ?string $userId = null,
        public readonly ?DateTimeInterface $occurredAt = null
    ) {
    }

    public static function create(Mobile $mobile, int|string $otp, string $type, ?string $userId = null): self
    {
        return new self($mobile, $otp, $type, $userId, new DateTimeImmutable());
    }
}
