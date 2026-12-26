<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Cache;
use Studiobarg\User\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\User\Domain\Services\RateLimiterInterface;

/**
 * Infrastructure Service: Redis Rate Limiter
 * 
 * Implements rate limiting using Redis/Cache.
 */
final class RedisRateLimiter implements RateLimiterInterface
{
    public function attempt(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $cacheKey = "rate_limit:{$key}";
        
        $attempts = Cache::get($cacheKey, 0);
        
        if ($attempts >= $maxAttempts) {
            $retryAfter = Cache::get("rate_limit:{$key}:ttl", $decaySeconds);
            throw new RateLimitExceededException(
                "Rate limit exceeded. Please try again later.",
                $retryAfter
            );
        }

        Cache::put($cacheKey, $attempts + 1, $decaySeconds);
        Cache::put("rate_limit:{$key}:ttl", $decaySeconds, $decaySeconds);

        return true;
    }

    public function remaining(string $key, int $maxAttempts): int
    {
        $cacheKey = "rate_limit:{$key}";
        $attempts = Cache::get($cacheKey, 0);
        
        return max(0, $maxAttempts - $attempts);
    }

    public function clear(string $key): void
    {
        Cache::forget("rate_limit:{$key}");
        Cache::forget("rate_limit:{$key}:ttl");
    }
}

