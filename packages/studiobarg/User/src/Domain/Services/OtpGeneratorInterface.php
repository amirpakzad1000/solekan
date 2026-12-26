<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Services;

/**
 * Domain Service Interface: OTP Generator
 * 
 * Abstraction for OTP code generation.
 */
interface OtpGeneratorInterface
{
    /**
     * Generate a new OTP code
     */
    public function generate(): int;

    /**
     * Get OTP expiry time in seconds
     */
    public function getExpiryTime(): int;
}

