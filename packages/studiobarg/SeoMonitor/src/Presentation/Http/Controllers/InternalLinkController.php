<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkReportStore;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkScanner;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class InternalLinkController
{
    public function index(Request $request, InternalLinkReportStore $store): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'tab' => ['nullable', 'in:suggestions,reviews,unlinked,pages'],
            'language' => ['nullable', 'in:fa,en'],
            'context' => ['nullable', 'in:article,service,page'],
        ]);
        $tab = $filters['tab'] ?? 'suggestions';
        $language = $filters['language'] ?? null;
        $context = $filters['context'] ?? null;
        $state = !$store->enabled() ? 'disabled' : ($store->ready() ? 'ready' : 'migration_required');
        $report = $state === 'ready' ? $store->latest() : null;
        $rows = null;
        if ($report !== null) {
            $items = collect($report[match ($tab) {
                'suggestions' => 'suggestions',
                'reviews' => 'reviews',
                default => 'pages',
            }])->filter(function (array $row) use ($tab, $language, $context, $report): bool {
                $page = $tab === 'suggestions' ? $row['target'] : ($tab === 'reviews' ? $row['source'] : $row);
                return (!$language || $page['locale'] === $language) && (!$context || $page['context'] === $context)
                    && ($tab !== 'unlinked' || ($report['analyzed'] > 0 && $row['incoming'] === 0));
            })->values();
            $current = LengthAwarePaginator::resolveCurrentPage();
            $rows = new LengthAwarePaginator($items->forPage($current, 25), $items->count(), 25, $current, [
                'path' => $request->url(), 'query' => $request->except('page'),
            ]);
        }

        return view('SeoMonitor::dashboard.internal-links', compact('state', 'report', 'rows', 'tab', 'language', 'context'));
    }

    public function scan(): RedirectResponse
    {
        Gate::authorize('runScan', EloquentAlert::class);
        $route = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.internal-links';
        try {
            app(InternalLinkScanner::class)->scan();
            return redirect()->route($route)->with('link_success', 'گزارش لینک‌سازی داخلی به‌روزرسانی شد.');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->route($route)->with('link_error', 'بررسی انجام نشد. تنظیمات، Migration و ماژول‌ها را بررسی کنید؛ گزارش قبلی حفظ شده است.');
        }
    }
}
