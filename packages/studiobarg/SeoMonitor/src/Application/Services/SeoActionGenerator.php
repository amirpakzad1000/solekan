<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Ports\EditorialActionSourceInterface;

final class SeoActionGenerator
{
    public function __construct(
        private readonly SeoActionSettings $settings,
        private readonly EditorialActionSourceInterface $editorial,
        private readonly AlertRepositoryInterface $alerts,
        private readonly SearchConsoleReport $report,
        private readonly SearchConsoleSettings $searchConsole,
        private readonly UrlInspectionSettings $inspection,
        private readonly InternalLinkReportStore $links,
        private readonly CrawlReportStore $crawl,
    ) {}

    /** @return array{candidates: list<SeoActionCandidate>, warnings: list<string>} */
    public function collect(): array
    {
        $candidates = [];
        $warnings = [];
        $scopes = $this->settings->scopes();

        // A failed optional source must not create fabricated evidence or discard other sources.
        $sources = [
            'editorial' => fn () => $this->editorial->candidates($this->settings->sampleSize()),
            'technical' => fn () => $this->technical(),
            'contextual_links' => fn () => $this->links->candidates(),
            'technical_crawl' => fn () => $this->crawl->candidates(),
        ];
        if (isset($scopes['gsc'])) {
            if (Schema::hasTable('seo_gsc_days') && Schema::hasTable('seo_gsc_rows')) {
                $sources['performance'] = fn () => $this->performance();
            } else {
                $warnings[] = 'performance_migration_required';
            }
            if ($this->inspection->enabled()) {
                if (Schema::hasTable('seo_gsc_inspections')) {
                    $sources['inspection'] = fn () => $this->inspections($scopes['gsc']);
                } else {
                    $warnings[] = 'inspection_migration_required';
                }
            }
        } elseif ($this->searchConsole->enabled()) {
            $warnings[] = 'property_unavailable';
        }

        foreach ($sources as $name => $source) {
            try {
                $items = [];
                foreach ($source() as $candidate) {
                    if ($candidate instanceof SeoActionCandidate && isset($scopes[$candidate->scope])) {
                        $items[] = $candidate;
                    }
                }
                array_push($candidates, ...$items);
            } catch (\Throwable) {
                $warnings[] = $name . '_unavailable';
            }
        }

        return compact('candidates', 'warnings');
    }

    /** Recent historical scan alerts are review tasks, not proof the issue is still present. */
    private function technical(): iterable
    {
        $kinds = [
            'sitemap_integrity_leak' => ['sitemap_review', 95],
            'invalid_jsonld' => ['schema_review', 80],
            'thin_content_indexed' => ['thin_content_review', 70],
            'canonical_drift_spike' => ['canonical_drift_review', 75],
            'internal_links_missing' => ['internal_links_review', 60],
        ];
        $seen = [];
        $cutoff = now()->subDays(30);

        foreach ($this->alerts->findRecent(200) as $alert) {
            $type = $alert->type()->value;
            if (! isset($kinds[$type]) || isset($seen[$type]) || $alert->detectedAt() < $cutoff) {
                continue;
            }
            $seen[$type] = true;
            [$kind, $priority] = $kinds[$type];
            yield new SeoActionCandidate(
                'local', $kind, $type, $type, null, $priority,
                [
                    'alert_id' => $alert->id(), 'detected_at' => $alert->detectedAt()->format(DATE_ATOM),
                    'severity' => $alert->severity()->value, 'message' => Str::limit($alert->message(), 500),
                ],
            );
        }
    }

    private function performance(): iterable
    {
        $data = $this->report->build(28, null);
        $period = ['from' => $data['from'], 'to' => $data['to']];
        // Do not turn missing site days or a known local cap into confident recommendations.
        if ($data['covered_days'] === 28 && ! $data['detail_limited']) {
            foreach ($data['opportunities'] as $row) {
                $url = (string) $row->page_url;
                yield new SeoActionCandidate(
                    'gsc', 'ctr_review', $url, Str::limit($url, 200), $url,
                    $row->impressions >= 500 && $row->position <= 10 ? 80 : 65,
                    [
                        ...$period, 'clicks' => (int) $row->clicks, 'impressions' => (int) $row->impressions,
                        'ctr' => (float) $row->ctr, 'position' => (float) $row->position,
                        'search_queries' => $this->report->topQueriesForPage($url, $period['from'], $period['to']),
                    ],
                );
            }
            foreach ($data['overlap'] as $row) {
                $keyword = (string) $row->query_text;
                yield new SeoActionCandidate(
                    'gsc', 'keyword_overlap', $keyword, Str::limit($keyword, 200), null, 65,
                    [...$period, 'page_count' => (int) $row->page_count, 'impressions' => (int) $row->impressions],
                );
            }
        }

        if ($data['can_report_decay']) {
            foreach ($data['decay'] as $row) {
                $url = (string) $row->page_url;
                yield new SeoActionCandidate(
                    'gsc', 'content_decay', $url, Str::limit($url, 200), $url,
                    $row->drop >= 35 && $row->previous_clicks >= 30 ? 90 : 75,
                    [
                        ...$period, 'previous_from' => $data['previous_from'], 'previous_to' => $data['previous_to'],
                        'clicks' => (int) $row->clicks, 'previous_clicks' => (int) $row->previous_clicks,
                        'drop_percent' => round((float) $row->drop, 2),
                    ],
                );
            }
        }
    }

    private function inspections(string $key): iterable
    {
        $rows = DB::table('seo_gsc_inspections')->where('property_key', $key)->where('managed', true)
            ->where('checked_at', '>=', now()->subDays(30))
            ->where(function ($query): void {
                $query->where('status', 'not_indexed')->orWhere('canonical_mismatch', true);
            })
            ->orderByRaw("CASE WHEN status = 'not_indexed' THEN 0 ELSE 1 END")
            ->orderByDesc('checked_at')->limit(100)->get();

        foreach ($rows as $row) {
            $evidence = [
                'checked_at' => $row->checked_at, 'last_crawl_time' => $row->last_crawl_time,
                'status' => $row->status, 'coverage_state' => $row->coverage_state,
                'google_canonical' => $row->google_canonical, 'user_canonical' => $row->user_canonical,
                'last_error' => $row->last_error,
            ];
            if ($row->status === 'not_indexed') {
                yield new SeoActionCandidate('gsc', 'index_review', $row->url, Str::limit($row->url, 200), $row->url, 95, $evidence);
            }
            if ($row->canonical_mismatch) {
                yield new SeoActionCandidate('gsc', 'google_canonical_review', $row->url, Str::limit($row->url, 200), $row->url, 85, $evidence);
            }
        }
    }
}
