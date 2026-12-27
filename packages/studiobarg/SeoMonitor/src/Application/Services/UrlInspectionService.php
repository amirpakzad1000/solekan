<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Studiobarg\SeoMonitor\Application\DTOs\UrlInspectionResult;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlInspectionPortInterface;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;

final class UrlInspectionService
{
    private const RETRY_MINUTES = 15;

    public function __construct(
        private readonly UrlInspectionPortInterface $google,
        private readonly UrlInspectionSettings $settings,
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sources,
        private readonly AlertRepositoryInterface $alerts,
        private readonly SeoMonitorEventPublisherInterface $events,
    ) {}

    public function inspect(string $url): UrlInspectionResult
    {
        $this->settings->assertEnabled();
        if (! $this->settings->allows($url)) {
            throw new SearchConsoleException('Use an exact public URL within the configured Search Console property.');
        }

        $key = $this->settings->key();
        $property = $this->settings->property();
        $hash = hash('sha256', $url);
        $attempt = $this->claim($key, $hash, $url);

        try {
            $result = $this->google->inspect($property, $url);
        } catch (\Throwable $error) {
            // A failed request consumes our safety budget, but never replaces the last successful snapshot.
            $this->row($key, $hash)->where('attempt_id', $attempt)->update(['last_error' => 'request_failed']);
            if ($error instanceof SearchConsoleException) {
                throw $error;
            }
            throw new SearchConsoleException('URL Inspection request failed.');
        }

        $created = DB::transaction(function () use ($key, $hash, $url, $attempt, $result): array {
            $row = $this->row($key, $hash)->lockForUpdate()->first();
            if ($row === null || $row->attempt_id !== $attempt) {
                throw new SearchConsoleException('Inspection was superseded by another attempt.');
            }

            $managed = (bool) $row->managed;
            $mismatch = $result->canonicalMismatch($url, $managed);
            $mask = $managed ? (($result->status() === 'not_indexed' ? 1 : 0) | ($mismatch ? 2 : 0)) : 0;
            // Unknown status is not evidence that a previous issue has resolved.
            if ($managed && $result->status() === 'unknown') {
                $mask |= ((int) $row->alert_mask & 1);
            }
            if ($managed && $result->googleCanonical === null) {
                $mask |= ((int) $row->alert_mask & 2);
            }
            $newIssues = $mask & ~((int) $row->alert_mask);
            $created = [];

            foreach ([
                1 => [AlertType::GOOGLE_INDEX_EXCLUSION, AlertSeverity::HIGH, 'A monitored indexable URL is excluded from the Google index.'],
                2 => [AlertType::GOOGLE_CANONICAL_MISMATCH, AlertSeverity::MEDIUM, 'Google selected a different canonical for a monitored URL. Review the canonical relationship.'],
            ] as $bit => [$type, $severity, $message]) {
                if (($newIssues & $bit) === 0) {
                    continue;
                }
                $alert = Alert::create(
                    id: (string) Str::uuid(),
                    type: $type,
                    severity: $severity,
                    message: $message,
                    metadata: [
                        'property_key' => $key, 'url' => $url, 'context' => $row->context,
                        'verdict' => $result->verdict, 'coverage_state' => $result->coverageState,
                        'google_canonical' => $result->googleCanonical, 'user_canonical' => $result->userCanonical,
                    ],
                );
                $this->alerts->save($alert);
                $created[] = $alert;
            }

            $this->row($key, $hash)->update([
                ...$result->fields(), 'canonical_mismatch' => $mismatch,
                'alert_mask' => $mask, 'checked_at' => now(), 'last_error' => null,
            ]);

            return $created;
        });

        // Publish only after the snapshot and alert records have committed.
        foreach ($created as $alert) {
            try {
                $this->events->publishAlertCreated($alert);
            } catch (\Throwable) {
                // A notification failure must not invalidate an already stored inspection.
                Log::warning('SEO Monitor: an inspection alert was saved but event publication failed.');
            }
        }

        return $result;
    }

    /**
     * Refresh the monitored inventory using the existing SEO audit source registry.
     * No generated URLs, redirects, or network requests during discovery.
     */
    public function discover(): int
    {
        $this->settings->assertEnabled();
        $key = $this->settings->key();
        $sources = $this->sources->all();
        if ($sources === []) {
            throw new SearchConsoleException('No SEO content sources are registered for inspection.');
        }

        $eligible = [];
        foreach ($sources as $source) {
            foreach ($this->seoPort->findForAudit($source->context) as $record) {
                if (! $record->shouldIndex || ! $record->shouldIncludeInSitemap) {
                    continue;
                }

                $url = $record->expectedCanonical ?? $record->canonical;
                if ($url === null || ($record->expectedCanonical !== null && $record->canonical !== $url)
                    || ! $this->settings->allows($url)) {
                    continue;
                }

                $hash = hash('sha256', $url);
                $eligible[$hash] ??= [
                    'property_key' => $key, 'url_hash' => $hash, 'url' => $url,
                    'managed' => true, 'context' => substr($source->context, 0, 100),
                ];
            }
        }

        // If any source throws, the previous inventory is not modified.
        DB::transaction(function () use ($key, $eligible): void {
            DB::table('seo_gsc_inspections')->where('property_key', $key)->where('managed', true)->update(['managed' => false]);
            foreach (array_chunk(array_values($eligible), 150) as $chunk) {
                DB::table('seo_gsc_inspections')->upsert($chunk, ['property_key', 'url_hash'], ['managed', 'context']);
            }
            DB::table('seo_gsc_inspections')->where('property_key', $key)->where('managed', false)
                ->where('alert_mask', '>', 0)->update(['alert_mask' => 0]);
        });

        return count($eligible);
    }

    public function dueUrls(int $limit): array
    {
        $this->settings->assertEnabled();
        $limit = min(max(1, $limit), $this->settings->batchSize(), $this->remaining());
        if ($limit < 1) {
            return [];
        }

        return DB::table('seo_gsc_inspections')->where('property_key', $this->settings->key())->where('managed', true)
            ->where(function (Builder $query): void {
                $query->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subDays($this->settings->recheckDays()));
            })
            ->where(function (Builder $query): void {
                $query->whereNull('last_attempted_at')->orWhere('last_attempted_at', '<=', now()->subMinutes(self::RETRY_MINUTES));
            })
            ->orderByRaw('CASE WHEN last_attempted_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('last_attempted_at')->orderBy('url_hash')->limit($limit)->pluck('url')->all();
    }

    public function remaining(): int
    {
        $used = (int) DB::table('seo_gsc_inspection_usage')->where('property_key', $this->settings->key())
            ->where('quota_day', CarbonImmutable::now('UTC')->toDateString())->value('attempts');

        return max(0, $this->settings->dailyLimit() - $used);
    }

    public function report(?string $url, ?string $status): array
    {
        $base = DB::table('seo_gsc_inspections')->where('property_key', $this->settings->key());
        $counts = (clone $base)->selectRaw('status, COUNT(*) AS count')->groupBy('status')->get();
        $stats = ['indexed' => 0, 'not_indexed' => 0, 'unknown' => 0, 'pending' => 0];
        foreach ($counts as $row) {
            $stats[$row->status ?? 'pending'] = (int) $row->count;
        }

        $query = clone $base;
        if ($url !== null) {
            $query->where('url_hash', hash('sha256', $url));
        }
        if ($status === 'pending') {
            $query->whereNull('status');
        } elseif ($status === 'mismatch') {
            $query->where('canonical_mismatch', true);
        } elseif ($status !== null) {
            $query->where('status', $status);
        }

        return [
            'stats' => $stats,
            'managed' => (clone $base)->where('managed', true)->count(),
            'mismatches' => (clone $base)->where('canonical_mismatch', true)->count(),
            'remaining' => $this->remaining(),
            'rows' => $query->orderByDesc('checked_at')->orderBy('url_hash')->paginate(25)->withQueryString(),
        ];
    }

    private function claim(string $key, string $hash, string $url): string
    {
        return DB::transaction(function () use ($key, $hash, $url): string {
            DB::table('seo_gsc_inspections')->insertOrIgnore([
                'property_key' => $key, 'url_hash' => $hash, 'url' => $url,
            ]);
            $row = $this->row($key, $hash)->lockForUpdate()->first();
            if ($row === null || ($row->last_attempted_at !== null
                && CarbonImmutable::parse($row->last_attempted_at)->greaterThan(now()->subMinutes(self::RETRY_MINUTES)))) {
                throw new SearchConsoleException('Please wait at least 15 minutes between inspections of the same URL.');
            }

            // Atomic counter shared by manual and scheduled inspection, including failed attempts.
            $day = CarbonImmutable::now('UTC')->toDateString();
            DB::table('seo_gsc_inspection_usage')->insertOrIgnore([
                'property_key' => $key, 'quota_day' => $day, 'attempts' => 0,
            ]);
            $reserved = DB::table('seo_gsc_inspection_usage')->where('property_key', $key)->where('quota_day', $day)
                ->where('attempts', '<', $this->settings->dailyLimit())->increment('attempts');
            if ($reserved !== 1) {
                throw new SearchConsoleException('The local daily inspection budget is exhausted. Try again on the next UTC day.');
            }

            $attempt = (string) Str::uuid();
            $this->row($key, $hash)->update(['last_attempted_at' => now(), 'attempt_id' => $attempt]);

            return $attempt;
        });
    }

    private function row(string $key, string $hash): Builder
    {
        return DB::table('seo_gsc_inspections')->where('property_key', $key)->where('url_hash', $hash);
    }
}
