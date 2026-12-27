<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Services;

use Illuminate\Cache\RateLimiter;
use Psr\Log\LoggerInterface;
use Studiobarg\Notification\Application\Contracts\TrackingBurstProtectorInterface;
use Throwable;

/**
 * CacheTrackingBurstProtector
 *
 * Enterprise Email Scanner Bot & Rapid Burst Countermeasure.
 *
 * Enterprise email firewalls (Proofpoint, Microsoft Defender for Office 365, Mimecast, Barracuda)
 * and security gateways automatically pre-fetch and click all links and pixels instantly upon email receipt.
 *
 * This countermeasure enforces a strict sliding burst rate-limit per (eventType, trackingCode, ipAddress).
 * When the burst threshold (e.g., 5 hits within 2 seconds) is reached:
 * - isBurst() returns true.
 * - The calling handler gracefully redirects the scanner/user or renders the transparent pixel.
 * - Duplicate database writes are skipped, preventing skewed open/click metrics and DB write contention.
 */
final class CacheTrackingBurstProtector implements TrackingBurstProtectorInterface
{
    public const DEFAULT_MAX_ATTEMPTS = 5;
    public const DEFAULT_DECAY_SECONDS = 2;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly int $maxAttempts = self::DEFAULT_MAX_ATTEMPTS,
        private readonly int $decaySeconds = self::DEFAULT_DECAY_SECONDS,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function isBurst(string $eventType, string $trackingCode, ?string $ipAddress): bool
    {
        $cleanIp = trim((string) $ipAddress);
        if ($cleanIp === '') {
            $cleanIp = '0.0.0.0';
        }

        $type = strtolower(trim($eventType));
        $code = strtolower(trim($trackingCode));
        $ipHash = sha1($cleanIp);

        // Deterministic cache key scoped to event type, tracking code, and client IP
        $key = "notification:burst:{$type}:{$code}:{$ipHash}";

        try {
            if ($this->limiter->tooManyAttempts($key, $this->maxAttempts)) {
                $this->logger?->info(
                    "Scanner bot burst detected for tracking [{$type}] on code [{$code}] from IP [{$cleanIp}]. Skipping duplicate DB log."
                );

                return true;
            }

            $this->limiter->hit($key, $this->decaySeconds);

            return false;
        } catch (Throwable $e) {
            // Fault-tolerant fail-open: If cache fails, do not crash tracking dispatch
            $this->logger?->warning("Tracking burst limiter error on key [{$key}]: {$e->getMessage()}", [
                'exception' => $e,
            ]);

            return false;
        }
    }
}

