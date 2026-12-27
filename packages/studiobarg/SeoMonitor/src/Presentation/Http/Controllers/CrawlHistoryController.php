<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\SeoMonitor\Application\Services\CrawlRegressionComparator;
use Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class CrawlHistoryController
{
    public function __invoke(Request $request, CrawlSnapshotStore $store, CrawlRegressionComparator $comparator): View
    {
        Gate::authorize('viewAny', EloquentAlert::class);
        $filters = $request->validate([
            'baseline' => ['nullable', 'integer', 'min:1'],
            'current' => ['nullable', 'integer', 'min:1'],
            'kind' => ['nullable', 'in:new,resolved,persistent,changed,unconfirmed'],
            'field' => ['nullable', 'in:http,redirect,canonical,noindex,nofollow,title'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $state = !$store->enabled() ? 'disabled' : ($store->ready() ? 'ready' : 'migration_required');
        $snapshots = $state === 'ready' ? $store->summaries() : [];
        $baseline = $current = $comparison = $events = $selectionError = null;
        $kind = $filters['kind'] ?? null;
        $field = $filters['field'] ?? null;
        $query = trim($filters['q'] ?? '');

        if ($state === 'ready' && $snapshots === [] && (isset($filters['current']) || isset($filters['baseline']))) {
            abort(404);
        }
        if ($state === 'ready' && $snapshots !== []) {
            $currentId = (int) ($filters['current'] ?? $snapshots[0]['id']);
            $current = $store->find($currentId);
            abort_if($current === null, 404);
            $previous = collect($snapshots)->first(static fn ($row) => (int) $row['id'] < $currentId);
            $baselineId = $filters['baseline'] ?? $previous['id'] ?? null;
            if ($baselineId !== null) {
                $baseline = $store->find((int) $baselineId);
                abort_if($baseline === null, 404);
                if ((int) $baseline['id'] >= $currentId) {
                    $selectionError = 'گزارش مبنا باید قدیمی‌تر از گزارش مقصد باشد.';
                } else {
                    $comparison = $comparator->compare($baseline, $current);
                }
            }
            if ($comparison !== null) {
                $items = collect($comparison['events'])->filter(static function (array $event) use ($kind, $field, $query): bool {
                    return ($kind === null || $event['kind'] === $kind)
                        && ($field === null || $event['field'] === $field)
                        && ($query === '' || str_contains(mb_strtolower(rawurldecode($event['url'])), mb_strtolower(rawurldecode($query))));
                })->values();
                $page = LengthAwarePaginator::resolveCurrentPage();
                $events = new LengthAwarePaginator($items->forPage($page, 25), $items->count(), 25, $page, [
                    'path' => $request->url(),
                    'query' => [...$request->except('page'), 'baseline' => $baseline['id'], 'current' => $current['id']],
                ]);
            }
        }

        return view('SeoMonitor::dashboard.crawl-history', compact(
            'state', 'snapshots', 'baseline', 'current', 'comparison', 'events', 'kind', 'field', 'query', 'selectionError'
        ));
    }
}
