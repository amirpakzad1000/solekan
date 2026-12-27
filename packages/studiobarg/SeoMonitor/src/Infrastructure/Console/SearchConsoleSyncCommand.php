<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSettings;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleSyncService;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;

final class SearchConsoleSyncCommand extends Command
{
    protected $signature = 'seo-monitor:gsc:sync {--days= : Number of days (1–31)} {--end= : Last finalized date (YYYY-MM-DD)} {--check : Check property access without importing}';
    protected $description = 'Import finalized Google Search Console search performance';

    public function handle(SearchConsoleSettings $settings, SearchConsolePortInterface $google, SearchConsoleSyncService $sync): int
    {
        if (! $settings->enabled()) {
            $this->warn('Search Console integration is disabled.');
            return self::FAILURE;
        }

        try {
            if ($this->option('check')) {
                $google->verify($settings->property());
                $this->info('Search Console property access verified.');
                return self::SUCCESS;
            }

            $days = filter_var($this->option('days') ?? config('seo-monitor.search_console.sync_days', 3), FILTER_VALIDATE_INT);
            $end = $settings->latestDate();
            if ($this->option('end') !== null) {
                $value = (string) $this->option('end');
                $parsed = date_parse_from_format('Y-m-d', $value);
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $parsed['error_count'] || $parsed['warning_count']) {
                    throw new SearchConsoleException('Use YYYY-MM-DD for --end.');
                }
                $end = CarbonImmutable::parse($value, 'America/Los_Angeles')->startOfDay();
            }
            if ($days === false || $days < 1 || $days > 31 || $end > $settings->latestDate()) {
                throw new SearchConsoleException('Choose 1–31 days ending on or before ' . $settings->latestDate()->toDateString() . '.');
            }
            $lock = Cache::lock('seo-monitor:gsc:' . $settings->key(), 21600);
            if (! $lock->get()) {
                $this->warn('A sync is already running.');
                return self::FAILURE;
            }
            try {
                $count = $sync->sync($days, $end);
            } finally {
                $lock->release();
            }
            $this->info("Imported {$count} finalized day(s). Missing dates are not treated as zeros.");

            return self::SUCCESS;
        } catch (SearchConsoleException $exception) {
            $this->error($exception->getMessage());
        } catch (\Throwable) {
            $this->error('Search Console sync failed. Check the database, cache and configuration; previously committed days remain available.');
        }

        return self::FAILURE;
    }
}
