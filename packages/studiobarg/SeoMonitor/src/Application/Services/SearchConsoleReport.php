<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SearchConsoleReport
{
    public function __construct(private readonly SearchConsoleSettings $settings) {}

    public function build(int $range, ?string $page, ?string $keyword = null): array
    {
        if (! in_array($range, [7, 28, 90], true)) {
            throw new \InvalidArgumentException('Unsupported reporting range.');
        }

        $key = $this->settings->key();
        $end = $this->settings->latestDate();
        $start = $end->subDays($range - 1);
        $previousEnd = $start->subDay();
        $previousStart = $previousEnd->subDays($range - 1);
        $from = $start->toDateString();
        $to = $end->toDateString();
        $prevFrom = $previousStart->toDateString();
        $prevTo = $previousEnd->toDateString();

        $days = $this->days($key, $from, $to)->orderBy('date')->get();
        $previousDays = $this->days($key, $prevFrom, $prevTo)->get();
        $pagesLimited = $days->contains(fn ($day) => (bool) $day->pages_limited);
        $previousPagesLimited = $previousDays->contains(fn ($day) => (bool) $day->pages_limited);
        $detailLimited = $days->contains(fn ($day) => $day->pages_limited || $day->queries_limited || $day->page_queries_limited);

        $current = $this->totals($this->period($key, $from, $to, $page));
        $previous = $this->totals($this->period($key, $prevFrom, $prevTo, $page));
        $complete = $days->count() === $range && $previousDays->count() === $range;
        $canCompare = $complete && ($page === null || (! $pagesLimited && ! $previousPagesLimited
            && $current['observed_days'] === $range && $previous['observed_days'] === $range));

        $queries = $this->rows($key, $from, $to, $page === null ? 'query' : 'page_query');
        if ($page !== null) {
            $queries->where('page_hash', hash('sha256', $page));
        }
        $queries = $this->grouped($queries, 'query_hash', 'query_text')->orderByDesc('clicks')->limit(20)->get();
        $pages = collect();
        $opportunities = collect();
        $decay = collect();
        $overlap = collect();
        if ($page === null) {
            $pages = $this->grouped($this->rows($key, $from, $to, 'page'), 'page_hash', 'page_url')
                ->orderByDesc('clicks')->limit(20)->get();
            $opportunities = $this->grouped($this->rows($key, $from, $to, 'page'), 'page_hash', 'page_url')
                ->havingRaw('SUM(impressions) >= ?', [100])
                ->havingRaw('SUM(position * impressions) >= 4 * SUM(impressions)')
                ->havingRaw('SUM(position * impressions) <= 20 * SUM(impressions)')
                ->havingRaw('100.0 * SUM(clicks) < 3 * SUM(impressions)')
                ->orderByDesc('impressions')->limit(10)->get();
            if ($complete && ! $pagesLimited && ! $previousPagesLimited) {
                $decay = $this->decay($key, $from, $to, $prevFrom, $prevTo);
            }

            // Multiple ranking URLs are a review signal, not proof of harmful cannibalization.
            $overlap = $this->grouped($this->rows($key, $from, $to, 'page_query'), 'query_hash', 'query_text')
                ->selectRaw('COUNT(DISTINCT page_hash) AS page_count')
                ->havingRaw('COUNT(DISTINCT page_hash) >= 2')
                ->havingRaw('SUM(impressions) >= ?', [100])
                ->orderByDesc('impressions')->limit(20)->get();
        }

        $keywordPages = $keyword === null ? collect() : $this->grouped(
            $this->rows($key, $from, $to, 'page_query')->where('query_hash', hash('sha256', $keyword)),
            'page_hash', 'page_url',
        )->orderByDesc('impressions')->limit(20)->get();

        $daily = $this->period($key, $from, $to, $page)
            ->select('date', 'clicks', 'impressions', 'position')->orderBy('date')->get();

        return [
            'from' => $from, 'to' => $to, 'range' => $range, 'page' => $page,
            'previous_from' => $prevFrom, 'previous_to' => $prevTo,
            'covered_days' => $days->count(), 'previous_covered_days' => $previousDays->count(),
            'last_sync' => $this->days($key, null, null)->max('synced_at'),
            'detail_limited' => $detailLimited, 'current' => $current, 'previous' => $previous,
            'can_compare' => $canCompare, 'can_report_decay' => $complete && ! $pagesLimited && ! $previousPagesLimited,
            'pages' => $pages, 'queries' => $queries, 'daily' => $daily,
            'opportunities' => $opportunities, 'decay' => $decay, 'overlap' => $overlap,
            'keyword' => $keyword, 'keyword_pages' => $keywordPages,
        ];
    }

    /** @return list<string> Search terms actually returned for this page, not generated keywords. */
    public function topQueriesForPage(string $page, string $from, string $to): array
    {
        return $this->grouped(
            $this->rows($this->settings->key(), $from, $to, 'page_query')->where('page_hash', hash('sha256', $page)),
            'query_hash', 'query_text',
        )->orderByDesc('impressions')->orderBy('query_hash')->limit(5)->pluck('query_text')->all();
    }

    /**
     * Strict finalized page window for a before/after action comparison.
     * Omitted days, capped page rows, and incomplete periods are not zero traffic.
     */
    public function completePageWindow(string $page, \Carbon\CarbonImmutable $start, \Carbon\CarbonImmutable $end): ?array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();
        $range = (int) $start->diffInDays($end) + 1;
        if ($from > $to || $range < 1 || $range > 90 || $to > $this->settings->latestDate()->toDateString()) {
            return null;
        }
        $key = $this->settings->key();
        $days = $this->days($key, $from, $to)->get(['date', 'pages_limited']);
        if ($days->count() !== $range || $days->contains(fn ($day) => (bool) $day->pages_limited)) {
            return null;
        }
        $metrics = $this->totals($this->period($key, $from, $to, $page));
        if ($metrics['observed_days'] !== $range) {
            return null;
        }
        return ['from' => $from, 'to' => $to, ...$metrics];
    }

    private function days(string $key, ?string $from, ?string $to): Builder
    {
        $query = DB::table('seo_gsc_days')->where('property_key', $key);
        return $from === null ? $query : $query->whereBetween('date', [$from, $to]);
    }

    private function rows(string $key, string $from, string $to, string $kind): Builder
    {
        return DB::table('seo_gsc_rows')->where('property_key', $key)->where('kind', $kind)->whereBetween('date', [$from, $to]);
    }

    private function period(string $key, string $from, string $to, ?string $page): Builder
    {
        return $page === null
            ? $this->days($key, $from, $to)
            : $this->rows($key, $from, $to, 'page')->where('page_hash', hash('sha256', $page));
    }

    private function totals(Builder $query): array
    {
        $result = $query->selectRaw('COUNT(DISTINCT date) AS observed_days')
            ->selectRaw('SUM(clicks) AS clicks, SUM(impressions) AS impressions, SUM(position * impressions) AS weighted_position')
            ->first();
        $impressions = (int) $result->impressions;
        $observed = (int) $result->observed_days;

        return [
            'observed_days' => $observed,
            'clicks' => $observed ? (int) $result->clicks : null,
            'impressions' => $observed ? $impressions : null,
            'ctr' => $impressions > 0 ? 100 * (int) $result->clicks / $impressions : null,
            'position' => $impressions > 0 ? (float) $result->weighted_position / $impressions : null,
        ];
    }

    private function grouped(Builder $query, string $hash, string $text): Builder
    {
        return $query->select($hash, $text)->selectRaw('SUM(clicks) AS clicks, SUM(impressions) AS impressions')
            ->selectRaw('100.0 * SUM(clicks) / NULLIF(SUM(impressions), 0) AS ctr')
            ->selectRaw('SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position')
            ->groupBy($hash, $text);
    }

    private function decay(string $key, string $from, string $to, string $prevFrom, string $prevTo): \Illuminate\Support\Collection
    {
        $previous = $this->grouped($this->rows($key, $prevFrom, $prevTo, 'page'), 'page_hash', 'page_url')
            ->havingRaw('SUM(clicks) >= 10')->orderByDesc('clicks')->limit(100)->get()->keyBy('page_hash');
        if ($previous->isEmpty()) {
            return collect();
        }

        return $this->grouped($this->rows($key, $from, $to, 'page')->whereIn('page_hash', $previous->keys()->all()), 'page_hash', 'page_url')
            ->get()->map(function ($row) use ($previous) {
                $row->previous_clicks = (int) $previous[$row->page_hash]->clicks;
                $row->drop = 100 * ($row->previous_clicks - (int) $row->clicks) / $row->previous_clicks;
                return $row;
            })->filter(fn ($row) => $row->drop >= 20)->sortByDesc('drop')->take(10)->values();
    }
}
