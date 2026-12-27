<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Studiobarg\SeoMonitor\Application\Services\SeoMonitoringService;

final class ScanSeoHealthJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;
    public int $timeout = 300; // 5 minutes

    public function __construct()
    {
        $this->onQueue((string) config('seo-monitor.queue', 'default'));
    }

    public function handle(SeoMonitoringService $monitoringService): void
    {
        $prefix = (string) config('seo-monitor.cache.prefix', 'seo_monitor');
        $cacheKey = $prefix . '.' . (string) config('seo-monitor.cache.last_scan_key', 'last_scan');
        $ttl = max(60, (int) config('seo-monitor.cache.ttl', 3600));
        $lockKey = $prefix . '.scan_lock';

        $lock = null;
        try {
            $lock = Cache::lock($lockKey, 240);
            if (! $lock->get()) {
                Log::info('[SEO Monitor] Scan job skipped: another scan is currently in progress.');

                return;
            }
        } catch (\Throwable) {
            // Driver may not support atomic locks; proceed safely without lock
            $lock = null;
        }

        try {
            Log::info('[SEO Monitor] Background health scan started.');
            $snapshot = $monitoringService->performHealthScan();

            Cache::put($cacheKey, $snapshot, $ttl);

            Log::info('[SEO Monitor] Background health scan completed successfully.');
        } catch (\Throwable $e) {
            Log::error('[SEO Monitor] Background health scan failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw $e;
        } finally {
            if ($lock !== null) {
                try {
                    $lock->release();
                } catch (\Throwable) {
                    // Ignore lock release failures
                }
            }
        }
    }
}
