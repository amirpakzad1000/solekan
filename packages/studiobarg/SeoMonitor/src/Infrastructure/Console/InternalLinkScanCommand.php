<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkScanner;

final class InternalLinkScanCommand extends Command
{
    protected $signature = 'seo-monitor:links:scan';
    protected $description = 'Build a bounded contextual internal-link report from stored public content (no HTTP)';

    public function handle(): int
    {
        try {
            $report = app(InternalLinkScanner::class)->scan();
            $this->info("Analyzed {$report['analyzed']} bodies; {$report['target_count']} eligible targets; {$report['suggestion_count']} candidate links in the bounded selection.");
            foreach ($report['warnings'] as $warning) {
                $this->warn($warning);
            }

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Internal link scan failed. Check the migration, configuration, and module availability. Previous report was not replaced.');

            return self::FAILURE;
        }
    }
}
