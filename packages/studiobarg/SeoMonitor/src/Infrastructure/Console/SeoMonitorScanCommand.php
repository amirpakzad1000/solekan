<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Studiobarg\SeoMonitor\Application\DTOs\SeoHealthSnapshot;
use Studiobarg\SeoMonitor\Application\Services\SeoMonitoringService;
use Studiobarg\SeoMonitor\Infrastructure\Jobs\ScanSeoHealthJob;

final class SeoMonitorScanCommand extends Command
{
    protected $signature = 'seo-monitor:scan 
                            {--sync : Run the scan synchronously in the current process}
                            {--queue= : Specify the queue name for the job}';

    protected $description = 'Scan SEO health and generate monitoring alerts asynchronously';

    public function __construct(
        private readonly SeoMonitoringService $monitoringService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! $this->option('sync')) {
            $queue = (string) ($this->option('queue') ?? config('seo-monitor.queue', 'default'));
            ScanSeoHealthJob::dispatch()->onQueue($queue);

            $this->info("✓ SEO health scan job dispatched to queue: [{$queue}]");

            return self::SUCCESS;
        }

        $this->info('Starting synchronous SEO health scan...');

        try {
            $snapshot = $this->monitoringService->performHealthScan();

            $this->info('Scan completed at: ' . $snapshot->scannedAt->format('Y-m-d H:i:s'));
            $this->displayMetrics($snapshot);
            $this->info('✓ SEO monitoring scan complete.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('[SEO Monitor] Console scan failed: ' . $e->getMessage(), ['exception' => $e]);
            $this->error('Scan failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    private function displayMetrics(SeoHealthSnapshot $snapshot): void
    {
        $this->newLine();
        $this->line('=== INDEX HEALTH ===');
        $this->line(sprintf('Total: %d indexable, %d noindex', $snapshot->indexHealth->totalIndexable, $snapshot->indexHealth->totalNoindex));
        foreach ($snapshot->indexHealth->contexts as $context => $stats) {
            $this->line(sprintf('  - %s (%s): %d indexable, %d noindex', $stats['label'], $context, $stats['indexable'], $stats['noindex']));
        }

        $this->newLine();
        $this->line('=== SITEMAP INTEGRITY ===');
        $this->line(sprintf('Total URLs: %d, Thin URLs in Sitemap: %d', $snapshot->sitemapIntegrity->totalUrls, $snapshot->sitemapIntegrity->thinUrlsInSitemap));
        foreach ($snapshot->sitemapIntegrity->contexts as $context => $stats) {
            $this->line(sprintf('  - %s (%s): %d total URLs, %d thin in sitemap', $stats['label'], $context, $stats['total'], $stats['thin']));
        }

        $this->newLine();
        $this->line('=== CANONICAL DRIFT ===');
        $this->line('Sampled: ' . $snapshot->canonicalDrift->totalSampled);
        $this->line('Self-Canonical: ' . $snapshot->canonicalDrift->selfCanonicalCount);
        $this->line('Fallback Canonical: ' . $snapshot->canonicalDrift->fallbackCanonicalCount);
        $this->line('Fallback %: ' . $snapshot->canonicalDrift->fallbackPercentage . '%');

        $this->newLine();
        $this->line('=== JSON-LD HEALTH ===');
        $this->line('Checked: ' . $snapshot->jsonLdHealth->totalChecked);
        $this->line('Valid: ' . $snapshot->jsonLdHealth->validJsonLd);
        $this->line('Invalid: ' . $snapshot->jsonLdHealth->invalidJsonLd);
        $this->line('Missing: ' . $snapshot->jsonLdHealth->missingJsonLd);
        $this->line('Offer Availability Issues: ' . $snapshot->jsonLdHealth->incorrectAvailability);

        $this->newLine();
        $this->line('=== INTERNAL LINKS HEALTH ===');
        $this->line('Pages with Links: ' . $snapshot->internalLinksHealth->totalWithLinks);
        $this->line('Pages without Parents: ' . $snapshot->internalLinksHealth->pagesWithoutParents);
        $this->line('Pages without Siblings: ' . $snapshot->internalLinksHealth->pagesWithoutSiblings);
        $this->line('Broken Link Candidates: ' . $snapshot->internalLinksHealth->brokenLinkCandidates);
        foreach ($snapshot->internalLinksHealth->contexts as $context => $stats) {
            $this->line(sprintf('  - %s (%s): %d with links, %d broken', $stats['label'], $context, $stats['with_links'], $stats['broken']));
        }

        $this->newLine();
    }
}
