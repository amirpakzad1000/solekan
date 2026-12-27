<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\SeoMonitor\Application\Services\TechnicalCrawler;
use Studiobarg\SeoMonitor\Application\Services\CrawlSnapshotStore;

final class TechnicalCrawlCommand extends Command
{
    protected $signature = 'seo-monitor:crawl';
    protected $description = 'Audit actual public HTTP responses of the configured StudioBarg site (bounded, anonymous same-origin GETs)';

    public function handle(): int
    {
        try {
            $report = app(TechnicalCrawler::class)->scan();
            $this->info("Requests: {$report['requests']}; HTTP page responses: {$report['received']}; HTML analyzed: {$report['analyzed']}; issues: {$report['issue_count']}.");
            $this->line("Stopped: {$report['stop_reason']}; this is a bounded sample, not a site-wide crawl.");
            foreach ($report['warnings'] as $warning) {
                $this->warn($warning);
            }
            $history = app(CrawlSnapshotStore::class);
            if ($history->enabled() && !$history->ready()) {
                $this->warn('Crawl history migration is missing; the latest report was saved without a snapshot.');
            }
            return self::SUCCESS;
        } catch (\RuntimeException $exception) {
            report($exception);
            $this->error($exception instanceof \PDOException ? 'Technical crawl failed during database access; check the migration and logs.' : $exception->getMessage());
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Technical crawl failed. Check site connectivity, migration, PHP extensions and application logs.');
        }
        return self::FAILURE;
    }
}
