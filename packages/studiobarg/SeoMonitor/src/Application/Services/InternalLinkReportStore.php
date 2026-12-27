<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;

final class InternalLinkReportStore
{
    public function enabled(): bool
    {
        return (bool) config('seo-monitor.internal_links.enabled', true);
    }

    public function sampleSize(): int
    {
        return max(1, min(150, (int) config('seo-monitor.internal_links.sample_size', 75)));
    }

    public function ready(): bool
    {
        return Schema::hasTable('seo_internal_link_reports');
    }

    public function assertReady(): void
    {
        if (!$this->enabled() || !$this->ready()) {
            throw new \RuntimeException('Internal link intelligence is disabled or its migration is missing.');
        }
    }

    private function scope(): string
    {
        return hash('sha256', 'local:' . rtrim((string) config('app.url'), '/'));
    }

    public function save(array $report): void
    {
        DB::table('seo_internal_link_reports')->upsert([[
            'scope_key' => $this->scope(),
            'report' => json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'scanned_at' => now(),
        ]], ['scope_key'], ['report', 'scanned_at']);
    }

    public function latest(): ?array
    {
        if (!$this->enabled() || !$this->ready()) {
            return null;
        }
        $row = DB::table('seo_internal_link_reports')->where('scope_key', $this->scope())->first();
        if (!$row) {
            return null;
        }

        return ['scanned_at' => $row->scanned_at, ...json_decode($row->report, true, 512, JSON_THROW_ON_ERROR)];
    }

    /** @return iterable<SeoActionCandidate> */
    public function candidates(): iterable
    {
        $report = $this->latest();
        if (!$report || \Carbon\CarbonImmutable::parse($report['scanned_at'])->lt(now()->subDays(7))) {
            return;
        }

        foreach ($report['suggestions'] as $row) {
            $source = $row['source'];
            $target = $row['target'];
            yield new SeoActionCandidate(
                'local', 'contextual_link_opportunity', $source['key'] . '>' . $target['key'],
                Str::limit($source['title'] . ' ← ' . $target['title'], 200), $source['url'], $row['priority'],
                ['locale' => $source['locale'], 'source_url' => $source['url'], 'target_url' => $target['url'],
                    'anchor' => $row['anchor'], 'observed_incoming' => $row['incoming'], 'title_mentioned' => $row['title_mentioned'],
                    'shared_tags' => $row['shared_tags'], 'scanned_at' => $report['scanned_at']],
            );
        }
        foreach ($report['reviews'] as $row) {
            $source = $row['source'];
            yield new SeoActionCandidate(
                'local', 'contextual_link_review', $source['key'] . '>' . $row['path'],
                Str::limit($source['title'] . ' — ' . $row['path'], 200), $source['url'],
                $row['state'] === 'not_public' ? 85 : 65,
                ['locale' => $source['locale'], 'source_url' => $source['url'], 'destination_path' => $row['path'],
                    'link_state' => $row['state'], 'scanned_at' => $report['scanned_at']],
            );
        }
    }
}
