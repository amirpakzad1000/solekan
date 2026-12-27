<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Compact, site-scoped history of successful/partial owner crawls, not stored HTML. */
final class CrawlSnapshotStore
{
    public function enabled(): bool
    {
        return (bool) config('seo-monitor.crawler.enabled', false)
            && (bool) config('seo-monitor.crawler.history.enabled', true);
    }

    public function ready(): bool
    {
        return Schema::hasTable('seo_crawl_snapshots');
    }

    public function scopeKey(): string
    {
        return hash('sha256', 'local:' . rtrim((string) config('app.url'), '/'));
    }

    public function retention(): int
    {
        return max(2, min(60, (int) config('seo-monitor.crawler.history.retention', 30)));
    }

    /** Called only while holding the current crawl report row lock, in the same DB transaction. */
    public function record(array $report, string $scannedAt, ?object $previous): void
    {
        // Preserve the phase-14 report as a baseline on the first successful phase-15 crawl.
        // Old reports deliberately have no observed title.
        if ($previous?->report !== null && $previous->scanned_at !== null && !$this->query()->exists()) {
            $this->insert(json_decode($previous->report, true, 512, JSON_THROW_ON_ERROR), $previous->scanned_at);
        }
        $this->insert($report, $scannedAt);
        $oldestKept = $this->query()->orderByDesc('id')->limit($this->retention())->pluck('id')->last();
        $this->query()->where('id', '<', $oldestKept)->delete();
    }

    /** Only metadata, so populating the history selector does not load every payload. */
    public function summaries(): array
    {
        if (!$this->enabled() || !$this->ready()) {
            return [];
        }
        return $this->query()->orderByDesc('id')->limit($this->retention())
            ->get(['id', 'scanned_at', 'observed_count', 'complete_count', 'html_count', 'stop_reason'])
            ->map(static fn ($row) => (array) $row)->all();
    }

    public function find(int $id): ?array
    {
        if (!$this->enabled() || !$this->ready()) {
            return null;
        }
        $row = $this->query()->where('id', $id)->first();
        return $row === null ? null : $this->decode($row);
    }

    /** Latest two saved reports only, for the read-only dashboard notice. */
    public function latestPair(): array
    {
        if (!$this->enabled() || !$this->ready()) {
            return [];
        }
        return $this->query()->orderByDesc('id')->limit(2)->get()
            ->map(fn ($row) => $this->decode($row))->reverse()->values()->all();
    }

    private function query(): Builder
    {
        return DB::table('seo_crawl_snapshots')->where('scope_key', $this->scopeKey());
    }

    private function insert(array $report, string $scannedAt): void
    {
        $rows = [];
        foreach (array_slice($report['rows'], 0, 120) as $row) {
            $complete = $row['error'] === null && is_int($row['status']);
            $html = $complete && $row['status'] === 200 && $row['analyzed'];
            $canonicalUrls = $html ? $row['canonical_urls'] : [];
            sort($canonicalUrls, SORT_STRING);
            $chain = $complete ? $row['redirect_chain'] : [];
            $rows[] = [
                'url' => $row['url'],
                'status' => $complete ? $row['status'] : null,
                'complete' => $complete,
                'html' => $html,
                'expected' => (bool) $row['expected'],
                'canonical_state' => $html ? $row['canonical_state'] : null,
                'canonical_target' => $canonicalUrls[0] ?? null,
                'canonical_hash' => $html ? $this->hash($canonicalUrls) : null,
                'noindex' => $html ? $row['noindex'] : null,
                'nofollow' => $html ? $row['nofollow'] : null,
                'title' => $html ? ($row['title'] ?? null) : null,
                'title_hash' => $html ? ($row['title_hash'] ?? null) : null,
                'redirect_state' => $complete ? $row['redirect_state'] : null,
                'redirect_target' => count($chain) > 1 ? end($chain) : null,
                'redirect_hash' => $complete ? $this->hash($chain) : null,
                'redirect_final_status' => $complete ? $row['redirect_final_status'] : null,
            ];
        }
        DB::table('seo_crawl_snapshots')->insert([
            'scope_key' => $this->scopeKey(),
            'scanned_at' => $scannedAt,
            'observed_count' => count($rows),
            'complete_count' => count(array_filter($rows, static fn ($row) => $row['complete'])),
            'html_count' => count(array_filter($rows, static fn ($row) => $row['html'])),
            'stop_reason' => $report['stop_reason'],
            'observations' => json_encode([
                'version' => 1,
                'robots_status' => $report['robots_error'] === null ? $report['robots_status'] : null,
                'rows' => $rows,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }

    private function decode(object $row): array
    {
        $payload = json_decode($row->observations, true, 512, JSON_THROW_ON_ERROR);
        if (($payload['version'] ?? null) !== 1) {
            throw new \RuntimeException('Unsupported crawl snapshot format.');
        }
        $data = (array) $row;
        unset($data['observations'], $data['scope_key']);
        return [...$data, 'robots_status' => $payload['robots_status'], 'rows' => $payload['rows']];
    }

    private function hash(array $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
