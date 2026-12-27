<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Services;

use Illuminate\Cache\RateLimiter as LaravelRateLimiter;
use Illuminate\Support\Facades\RateLimiter;
use Studiobarg\Form\Domain\Exceptions\RateLimitExceededException;

/**
 * Enforces strict, synchronous rate limiting per IP and Form ID.
 * Must execute prior to file processing or database persistence to prevent denial-of-service and bot spam.
 */
class FormSubmissionRateLimiter
{
    public function __construct(
        private readonly ?LaravelRateLimiter $rateLimiter = null
    ) {
    }

    private function getLimiter(): LaravelRateLimiter
    {
        return $this->rateLimiter ?? app(LaravelRateLimiter::class);
    }

    private function resolveKey(string $ip, string $formId): string
    {
        return "form-submission:{$ip}:{$formId}";
    }

    private function getMaxAttempts(): int
    {
        try {
            if (function_exists('config')) {
                $max = config('form.rate_limits.submit.max_attempts')
                    ?? config('form.spam_protection.rate_limiting.max_attempts');
                if (is_numeric($max) && (int) $max > 0) {
                    return (int) $max;
                }
            }
        } catch (\Throwable) {
            // Container not booted in pure unit tests
        }

        return 5;
    }

    private function getDecaySeconds(): int
    {
        try {
            if (function_exists('config')) {
                $minutes = config('form.rate_limits.submit.decay_minutes')
                    ?? config('form.spam_protection.rate_limiting.decay_minutes');
                if (is_numeric($minutes) && (int) $minutes > 0) {
                    return (int) $minutes * 60;
                }
            }
        } catch (\Throwable) {
            // Container not booted in pure unit tests
        }

        return 3600; // 1 hour
    }

    /**
     * Synchronously verify that the client has not exceeded allowed submission attempts.
     * Throws RateLimitExceededException if blocked.
     */
    public function check(string $ip, string $formId): void
    {
        $key = $this->resolveKey($ip, $formId);
        $limiter = $this->getLimiter();

        if ($limiter->tooManyAttempts($key, $this->getMaxAttempts())) {
            $seconds = $limiter->availableIn($key);
            throw new RateLimitExceededException($seconds);
        }
    }

    /**
     * Record a submission attempt.
     */
    public function hit(string $ip, string $formId): void
    {
        $key = $this->resolveKey($ip, $formId);
        $this->getLimiter()->hit($key, $this->getDecaySeconds());
    }

    /**
     * Clear rate limit attempts for testing or administrative reset.
     */
    public function clear(string $ip, string $formId): void
    {
        $key = $this->resolveKey($ip, $formId);
        $this->getLimiter()->clear($key);
    }
}

