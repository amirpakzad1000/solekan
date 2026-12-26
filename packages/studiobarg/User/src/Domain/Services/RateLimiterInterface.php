<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Services;

/**
 * Domain Service Interface: Rate Limiter
 * 
 * Abstraction for rate limiting operations.
 */
interface RateLimiterInterface
{
    /**
     * Attempt to perform an action with rate limiting
     * 
     * @param string $key Rate limit key (e.g., "login:user_id" or "otp:mobile")
     * @param int $maxAttempts Maximum number of attempts
     * @param int $decaySeconds Time window in seconds
     * @return bool True if allowed, false if rate limit exceeded
     */
    public function attempt(string $key, int $maxAttempts, int $decaySeconds): bool;

    /**
     * Get remaining attempts
     */
    public function remaining(string $key, int $maxAttempts): int;

    /**
     * Clear rate limit for a key
     */
    public function clear(string $key): void;
}

