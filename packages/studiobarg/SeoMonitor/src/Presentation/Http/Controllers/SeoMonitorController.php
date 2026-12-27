<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Studiobarg\SeoMonitor\Application\Services\SeoMonitoringService;
use Studiobarg\SeoMonitor\Application\Services\CrawlRegressionComparator;
use Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class SeoMonitorController extends Controller
{
    public function __construct(
        private readonly SeoMonitoringService $monitoringService,
        private readonly AlertRepositoryInterface $alertRepository
    ) {
    }

    public function index(Request $request, CrawlSnapshotStore $history, CrawlRegressionComparator $comparator): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);

        $cacheKey = $this->cacheKey();
        $ttl = $this->cacheTtl();
        $snapshot = $this->cacheEnabled() ? Cache::get($cacheKey) : null;

        if ($snapshot === null) {
            $snapshot = $this->monitoringService->performHealthScan();
            if ($this->cacheEnabled()) {
                Cache::put($cacheKey, $snapshot, $ttl);
            }
        }

        $alerts = $this->alertRepository->findRecent(50);

        $historyNotice = null;
        try {
            $pair = $history->latestPair();
            if (count($pair) === 2) {
                $comparison = $comparator->compare($pair[0], $pair[1]);
                if ($comparison['counts']['new'] > 0) {
                    $historyNotice = ['count' => $comparison['counts']['new'], 'at' => $pair[1]['scanned_at'],
                        'baseline' => $pair[0]['id'], 'current' => $pair[1]['id']];
                }
            }
        } catch (\Throwable $exception) {
            report($exception); // An optional historical report must not break the existing dashboard.
        }

        return view('SeoMonitor::dashboard.index', [
            'snapshot' => $snapshot,
            'alerts' => $alerts,
            'historyNotice' => $historyNotice,
        ]);
    }

    public function alerts(Request $request): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);

        $limit = max(1, min(500, $request->integer('limit', 100)));
        $alerts = $this->alertRepository->findAll($limit);

        return view('SeoMonitor::dashboard.alerts', [
            'alerts' => $alerts,
        ]);
    }

    public function scan(): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);

        $this->forgetCachedSnapshots();
        $snapshot = $this->monitoringService->performHealthScan();

        if ($this->cacheEnabled()) {
            Cache::put($this->cacheKey(), $snapshot, $this->cacheTtl());
        }

        return redirect()->route('admin.seo-monitor.index')
            ->with('success', __('seo-monitor::seo-monitor.messages.scan_completed'));
    }

    public function clearCache(): RedirectResponse
    {
        Gate::authorize('clearCache', EloquentAlert::class);

        $this->forgetCachedSnapshots();

        return redirect()->route('admin.seo-monitor.index')
            ->with('success', __('seo-monitor::seo-monitor.messages.cache_cleared'));
    }

    private function forgetCachedSnapshots(): void
    {
        Cache::forget($this->cacheKey());
        Cache::forget('seo_monitor_last_scan');
    }

    private function cacheEnabled(): bool
    {
        return (bool) config('seo-monitor.cache.enabled', true);
    }

    private function cacheKey(): string
    {
        $prefix = (string) config('seo-monitor.cache.prefix', 'seo_monitor');
        $key = (string) config('seo-monitor.cache.last_scan_key', 'last_scan');

        return $prefix . '.' . $key;
    }

    private function cacheTtl(): int
    {
        return max(60, (int) config('seo-monitor.cache.ttl', 3600));
    }
}
