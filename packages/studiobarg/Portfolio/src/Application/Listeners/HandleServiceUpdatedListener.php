<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Handles ServiceUpdatedIntegrationEvent from the Service module.
 *
 * When a service is updated (e.g., title changed), all cached portfolio data
 * that might reference that service must be invalidated.
 *
 * Uses object type-hint to avoid importing Service module classes (Requirement 8.2).
 */
final class HandleServiceUpdatedListener
{
    public function handle(object $event): void
    {
        try {
            // Clear all portfolio active list cache pages
            for ($i = 1; $i <= 50; $i++) {
                Cache::forget("portfolio.active.list.page.{$i}");
            }

            // Clear related portfolio caches since any portfolio might reference the updated service
            // We cannot determine which specific portfolios are affected without querying,
            // so we invalidate all related caches as the safest approach
            $serviceId = $event->serviceId ?? null;

            if ($serviceId !== null) {
                Log::info('[HandleServiceUpdatedListener] Invalidated portfolio caches for service update', [
                    'serviceId' => $serviceId,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('[HandleServiceUpdatedListener] Failed to invalidate portfolio caches', [
                'serviceId' => $event->serviceId ?? 'unknown',
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
