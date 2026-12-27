<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Listeners;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;

final class HandleServiceDeletedListener
{
    public function handle(ServiceDeletedIntegrationEvent $event): void
    {
        try {
            // Remove the deleted service from all portfolio associations
            DB::table('portfolio_service')
                ->where('service_id', $event->serviceId)
                ->delete();

            // Invalidate portfolio cache entries
            for ($i = 1; $i <= 50; $i++) {
                Cache::forget("portfolio.active.list.page.{$i}");
            }
        } catch (\Throwable $e) {
            Log::error('[HandleServiceDeletedListener] Failed to handle service deletion', [
                'serviceId' => $event->serviceId,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
