<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class SeoActionService
{
    public const STATUSES = ['open', 'in_progress', 'completed', 'dismissed'];
    public const TRANSITIONS = [
        'open' => ['in_progress', 'completed', 'dismissed'],
        'in_progress' => ['open', 'completed', 'dismissed'],
        'completed' => ['open'],
        'dismissed' => ['open'],
    ];

    public function __construct(
        private readonly SeoActionSettings $settings,
        private readonly SeoActionGenerator $generator,
        private readonly SearchConsoleReport $report,
        private readonly SearchConsoleSettings $searchConsole,
        private readonly UrlInspectionSettings $inspection,
    ) {}

    public function ready(): bool
    {
        return Schema::hasTable('seo_action_items') && Schema::hasTable('seo_action_events');
    }

    /** Refresh suggestions; existing workflow decisions and baselines are never reset by the rules. */
    public function refresh(): array
    {
        $this->assertReady();
        $result = $this->generator->collect();
        $scopes = $this->settings->scopes();
        $created = 0;
        $detected = 0;
        $seen = [];
        DB::transaction(function () use ($result, $scopes, &$created, &$detected, &$seen): void {
            foreach ($result['candidates'] as $candidate) {
                $scopeKey = $scopes[$candidate->scope] ?? null;
                if ($scopeKey === null) {
                    continue;
                }
                $fingerprint = $candidate->fingerprint();
                $signature = $scopeKey . ':' . $fingerprint;
                if (isset($seen[$signature])) {
                    continue;
                }
                $seen[$signature] = true;
                $now = now();
                $fields = [
                    'label' => $candidate->label, 'url' => $candidate->url,
                    'url_hash' => $candidate->url === null ? null : hash('sha256', $candidate->url),
                    'priority' => max(0, min(100, $candidate->priority)),
                    'evidence' => $this->encode($candidate->evidence),
                    'last_detected_at' => $now, 'updated_at' => $now,
                ];
                $created += DB::table('seo_action_items')->insertOrIgnore([
                    'id' => (string) Str::uuid(), 'scope' => $candidate->scope, 'scope_key' => $scopeKey,
                    'fingerprint' => $fingerprint, 'kind' => $candidate->kind, 'target' => $candidate->target,
                    'status' => 'open', 'first_detected_at' => $now, 'created_at' => $now, ...$fields,
                ]);
                DB::table('seo_action_items')->where('scope_key', $scopeKey)->where('fingerprint', $fingerprint)->update($fields);
                $detected++;
            }
        });
        return ['created' => $created, 'detected' => $detected, 'warnings' => $result['warnings']];
    }

    public function listing(string $status, ?string $scope, ?string $url): array
    {
        $base = $this->visible();
        $counts = (clone $base)->selectRaw('status, COUNT(*) AS count')->groupBy('status')->get();
        $stats = array_fill_keys(self::STATUSES, 0);
        foreach ($counts as $row) {
            $stats[$row->status] = (int) $row->count;
        }
        $query = clone $base;
        if ($status === 'active') {
            $query->whereIn('status', ['open', 'in_progress']);
        } elseif (in_array($status, self::STATUSES, true)) {
            $query->where('status', $status);
        }
        if ($scope !== null) {
            $query->where('scope', $scope);
        }
        if ($url !== null) {
            $query->where('url_hash', hash('sha256', $url));
        }

        return [
            'counts' => $stats,
            'rows' => $query->orderByDesc('priority')->orderByDesc('last_detected_at')->orderBy('id')->paginate(25)->withQueryString(),
        ];
    }

    public function find(string $id): ?object
    {
        $row = $this->visible()->where('id', $id)->first();
        return $row === null ? null : $this->decodeRow($row);
    }

    public function events(string $id): array
    {
        if ($this->find($id) === null) {
            return [];
        }
        return DB::table('seo_action_events')->where('action_id', $id)->orderByDesc('created_at')->orderBy('id')->limit(100)->get()->all();
    }

    public function transition(string $id, string $expected, string $to, string $actor, ?string $note): void
    {
        $this->assertReady();
        $note = trim((string) $note);
        DB::transaction(function () use ($id, $expected, $to, $actor, $note): void {
            $row = $this->visible()->where('id', $id)->lockForUpdate()->first();
            if ($row === null) {
                throw new SeoActionException('Action is not available in this scope.');
            }
            $row = $this->decodeRow($row);
            if ($row->status !== $expected) {
                throw new SeoActionException('The status changed. Reload this action before editing it.');
            }
            if (! in_array($to, self::TRANSITIONS[$row->status] ?? [], true)) {
                throw new SeoActionException('This status transition is not permitted.');
            }
            if (in_array($to, ['completed', 'dismissed', 'open'], true) && $note === '') {
                throw new SeoActionException('Add a short note explaining this decision.');
            }

            $now = now();
            $changes = ['status' => $to, 'updated_by' => $actor, 'updated_at' => $now];
            // Capture a baseline when work starts, not retrospectively when a change is completed.
            $baseline = $row->baseline;
            if ($to === 'in_progress') {
                $baseline = $this->baseline($row);
                $changes += ['started_at' => $now, 'baseline' => $baseline === null ? null : $this->encode($baseline)];
            } elseif ($to === 'completed') {
                $changes['completed_at'] = $now;
            } elseif ($to === 'open') {
                $changes += ['started_at' => null, 'completed_at' => null, 'baseline' => null];
            }

            DB::table('seo_action_items')->where('id', $id)->update($changes);
            DB::table('seo_action_events')->insert([
                'id' => (string) Str::uuid(), 'action_id' => $id,
                'from_status' => $row->status, 'to_status' => $to, 'actor_id' => $actor,
                'note' => $note !== '' ? $note : null,
                'details' => $this->encode([
                    'evidence' => $row->evidence, 'baseline' => $baseline,
                    'started_at' => $row->started_at, 'previous_completed_at' => $row->completed_at,
                ]),
                'created_at' => $now,
            ]);
        });
    }

    /** Save an operator's assessment and the evidence available at review time. */
    public function recordReview(string $id, string $actor, string $note): void
    {
        $this->assertReady();
        $note = trim($note);
        if ($note === '') {
            throw new SeoActionException('Enter an assessment note.');
        }
        DB::transaction(function () use ($id, $actor, $note): void {
            $row = $this->visible()->where('id', $id)->lockForUpdate()->first();
            if ($row === null || $row->status !== 'completed') {
                throw new SeoActionException('Assessments can be recorded only for completed actions.');
            }
            $row = $this->decodeRow($row);
            DB::table('seo_action_events')->insert([
                'id' => (string) Str::uuid(), 'action_id' => $id,
                'from_status' => 'completed', 'to_status' => 'completed', 'actor_id' => $actor,
                'note' => $note, 'details' => $this->encode(['evaluation' => $this->evaluation($row)]), 'created_at' => now(),
            ]);
            DB::table('seo_action_items')->where('id', $id)->update(['updated_by' => $actor, 'updated_at' => now()]);
        });
    }

    public function evaluation(object $row): array
    {
        if ($row->status !== 'completed' || $row->completed_at === null) {
            return ['state' => 'not_completed'];
        }
        if ($row->scope !== 'gsc' || ! $row->url) {
            return ['state' => 'manual'];
        }
        $completed = CarbonImmutable::parse($row->completed_at);
        if (in_array($row->kind, ['ctr_review', 'content_decay'], true)) {
            $baseline = $row->baseline;
            if (! is_array($baseline)) {
                return ['state' => 'no_baseline'];
            }
            $from = $completed->setTimezone('America/Los_Angeles')->startOfDay()->addDay();
            $to = $from->addDays(27);
            if ($to->toDateString() > $this->searchConsole->latestDate()->toDateString()) {
                return ['state' => 'waiting_window', 'from' => $from->toDateString(), 'to' => $to->toDateString()];
            }
            try {
                $after = $this->report->completePageWindow($row->url, $from, $to);
            } catch (\Throwable) {
                $after = null;
            }
            return $after === null
                ? ['state' => 'missing_data', 'from' => $from->toDateString(), 'to' => $to->toDateString()]
                : ['state' => 'observed', 'before' => $baseline, 'after' => $after];
        }

        if (in_array($row->kind, ['index_review', 'google_canonical_review'], true)
            && $this->inspection->enabled() && Schema::hasTable('seo_gsc_inspections')) {
            $snapshot = DB::table('seo_gsc_inspections')->where('property_key', $row->scope_key)
                ->where('url_hash', hash('sha256', $row->url))->where('managed', true)->first();
            try {
                $fresh = $snapshot && $snapshot->checked_at && $snapshot->last_crawl_time
                    && CarbonImmutable::parse($snapshot->checked_at)->greaterThan($completed)
                    && CarbonImmutable::parse($snapshot->last_crawl_time)->greaterThan($completed);
            } catch (\Throwable) {
                $fresh = false;
            }
            if (! $fresh || $snapshot->status === 'unknown'
                || ($row->kind === 'google_canonical_review' && $snapshot->google_canonical === null)) {
                return ['state' => 'waiting_inspection'];
            }
            $issueRemains = $row->kind === 'index_review' ? $snapshot->status !== 'indexed' : (bool) $snapshot->canonical_mismatch;
            return ['state' => 'inspection_observed', 'issue_remains' => $issueRemains, 'checked_at' => $snapshot->checked_at,
                'last_crawl_time' => $snapshot->last_crawl_time];
        }

        return ['state' => 'manual'];
    }

    private function baseline(object $row): ?array
    {
        if ($row->scope !== 'gsc' || ! $row->url || ! in_array($row->kind, ['ctr_review', 'content_decay'], true)) {
            return null;
        }
        try {
            $end = $this->searchConsole->latestDate();
            return $this->report->completePageWindow($row->url, $end->subDays(27), $end);
        } catch (\Throwable) {
            return null;
        }
    }

    private function visible(): Builder
    {
        $scopes = $this->settings->scopes();
        return DB::table('seo_action_items')->where(function (Builder $query) use ($scopes): void {
            foreach ($scopes as $scope => $key) {
                $query->orWhere(fn (Builder $part) => $part->where('scope', $scope)->where('scope_key', $key));
            }
        });
    }

    private function decodeRow(object $row): object
    {
        $row->evidence = json_decode($row->evidence, true, 512, JSON_THROW_ON_ERROR);
        $row->baseline = $row->baseline === null ? null : json_decode($row->baseline, true, 512, JSON_THROW_ON_ERROR);
        return $row;
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function assertReady(): void
    {
        if (! $this->settings->enabled() || ! $this->ready()) {
            throw new SeoActionException('SEO Action Center is disabled or its migrations are missing.');
        }
    }
}
