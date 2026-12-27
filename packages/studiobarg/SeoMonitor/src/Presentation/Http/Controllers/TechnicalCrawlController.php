<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\CrawlReportStore;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class TechnicalCrawlController
{
    public function __invoke(Request $request, CrawlReportStore $store): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'tab' => ['nullable', 'in:issues,responses,redirects,isolated'],
            'status' => ['nullable', 'in:2xx,3xx,4xx,5xx,transport'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $tab = $filters['tab'] ?? 'issues';
        $status = $filters['status'] ?? null;
        $query = trim($filters['q'] ?? '');
        $state = !$store->enabled() ? 'disabled' : ($store->ready() ? 'ready' : 'migration_required');
        $report = $state === 'ready' ? $store->latest() : null;
        $rows = null;
        if ($report !== null) {
            $items = $tab === 'issues' ? collect($report['issues']) : collect($report['rows'])->filter(
                fn ($row) => match ($tab) {
                    'redirects' => $row['redirect_state'] !== null,
                    'isolated' => in_array($row['url'], $report['isolated'], true),
                    default => true,
                }
            );
            $items = $items->filter(function (array $row) use ($tab, $status, $query): bool {
                if ($query !== '' && !str_contains(mb_strtolower(rawurldecode($row['url'])), mb_strtolower(rawurldecode($query)))) {
                    return false;
                }
                if ($tab === 'issues' || $status === null) {
                    return true;
                }
                return $status === 'transport' ? $row['error'] !== null
                    : $row['error'] === null && $row['status'] !== null && intdiv($row['status'], 100) . 'xx' === $status;
            })->values();
            $current = LengthAwarePaginator::resolveCurrentPage();
            $rows = new LengthAwarePaginator($items->forPage($current, 25), $items->count(), 25, $current, [
                'path' => $request->url(), 'query' => $request->except('page'),
            ]);
        }

        return view('SeoMonitor::dashboard.technical-crawl', compact('state', 'report', 'rows', 'tab', 'status', 'query'));
    }
}
