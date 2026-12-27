<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;

final class SearchConsoleSyncService
{
    public function __construct(
        private readonly SearchConsolePortInterface $google,
        private readonly SearchConsoleSettings $settings,
    ) {}

    public function sync(int $days, CarbonImmutable $end): int
    {
        if (! $this->settings->enabled() || $days < 1 || $days > 31 || $end > $this->settings->latestDate()) {
            throw new SearchConsoleException('Invalid sync range or Search Console is disabled.');
        }

        $property = $this->settings->property();
        $key = $this->settings->key();
        $start = $end->subDays($days - 1)->toDateString();
        $last = $end->toDateString();
        $totals = $this->google->query($property, $this->parameters($start, $last, ['date'], 'byProperty', 31));
        $count = 0;
        $seen = [];

        foreach ($totals as $total) {
            $date = $this->keys($total, 1)[0];
            if ($date < $start || $date > $last || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || isset($seen[$date])) {
                throw new SearchConsoleException('Unexpected Search Console date.');
            }
            [$year, $month, $day] = array_map('intval', explode('-', $date));
            if (! checkdate($month, $day, $year)) {
                throw new SearchConsoleException('Invalid Search Console calendar date.');
            }
            $seen[$date] = true;
            $metrics = $this->metrics($total);

            // Fetch everything before replacing a stored day. A failed request never overwrites it.
            $details = [];
            $limits = [];
            foreach (['page' => ['page'], 'query' => ['query'], 'page_query' => ['page', 'query']] as $kind => $dimensions) {
                [$details[$kind], $limits[$kind]] = $this->detail($property, $key, $date, $kind, $dimensions);
            }

            DB::transaction(function () use ($key, $date, $metrics, $details, $limits): void {
                DB::table('seo_gsc_days')->upsert([[
                    'property_key' => $key, 'date' => $date, ...$metrics,
                    'pages_limited' => $limits['page'], 'queries_limited' => $limits['query'],
                    'page_queries_limited' => $limits['page_query'], 'synced_at' => now(),
                ]], ['property_key', 'date']);
                DB::table('seo_gsc_rows')->where('property_key', $key)->where('date', $date)->delete();
                foreach ($details as $rows) {
                    foreach (array_chunk($rows, 75) as $chunk) {
                        DB::table('seo_gsc_rows')->insert($chunk);
                    }
                }
            });
            $count++;
        }

        return $count;
    }

    private function detail(string $property, string $key, string $date, string $kind, array $dimensions): array
    {
        $cap = $this->settings->rowCap();
        $rows = [];
        for ($offset = 0; $offset < $cap;) {
            $limit = min(1000, $cap - $offset);
            $batch = $this->google->query($property, $this->parameters(
                $date, $date, $dimensions, $kind === 'query' ? 'byProperty' : 'byPage', $limit, $offset,
            ));

            if (count($batch) > $limit) {
                throw new SearchConsoleException('Unexpected Search Console batch size.');
            }

            foreach ($batch as $item) {
                $keys = $this->keys($item, count($dimensions));
                $page = $kind === 'query' ? null : $keys[0];
                $query = $kind === 'page' ? null : $keys[count($keys) - 1];
                $hash = hash('sha256', json_encode($keys, JSON_THROW_ON_ERROR));
                if (isset($rows[$hash])) {
                    throw new SearchConsoleException('Duplicate Search Console row; retry sync.');
                }
                $rows[$hash] = [
                    'property_key' => $key, 'date' => $date, 'kind' => $kind, 'row_hash' => $hash,
                    'page_hash' => $page === null ? null : hash('sha256', $page), 'page_url' => $page,
                    'query_hash' => $query === null ? null : hash('sha256', $query), 'query_text' => $query,
                    ...$this->metrics($item),
                ];
            }
            $offset += count($batch);
            if (count($batch) < $limit) {
                return [array_values($rows), false];
            }
        }

        return [array_values($rows), true];
    }

    private function parameters(string $start, string $end, array $dimensions, string $aggregation, int $limit, int $offset = 0): array
    {
        return [
            'startDate' => $start, 'endDate' => $end, 'dimensions' => $dimensions,
            'type' => 'web', 'dataState' => 'final', 'aggregationType' => $aggregation,
            'rowLimit' => $limit, 'startRow' => $offset,
        ];
    }

    private function keys(mixed $row, int $count): array
    {
        $keys = is_array($row) ? ($row['keys'] ?? null) : null;
        if (! is_array($keys) || ! array_is_list($keys) || count($keys) !== $count) {
            throw new SearchConsoleException('Unexpected Search Console dimension keys.');
        }

        foreach ($keys as $key) {
            if (! is_string($key) || $key === '' || strlen($key) > 8192) {
                throw new SearchConsoleException('Unexpected Search Console dimension value.');
            }
        }

        return $keys;
    }

    private function metrics(array $row): array
    {
        foreach (['clicks', 'impressions', 'position'] as $name) {
            $value = $row[$name] ?? null;
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || $value < 0
                || ($name !== 'position' && ($value >= PHP_INT_MAX || floor($value) != $value))) {
                throw new SearchConsoleException('Invalid Search Console metrics.');
            }
        }

        return ['clicks' => (int) $row['clicks'], 'impressions' => (int) $row['impressions'], 'position' => (float) $row['position']];
    }
}
