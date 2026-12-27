<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionService;
use Studiobarg\SeoMonitor\Application\Services\UrlInspectionSettings;

final class UrlInspectionCommand extends Command
{
    protected $signature = 'seo-monitor:gsc:inspect {url? : Exact public URL} {--batch : Refresh registered sources and inspect due URLs} {--limit= : Maximum URLs for a batch}';
    protected $description = 'Read and store Google index inspection results';

    public function handle(UrlInspectionService $service, UrlInspectionSettings $settings): int
    {
        $count = 0;
        try {
            $settings->assertEnabled();
            $url = $this->argument('url');
            if ($this->option('batch')) {
                if ($url !== null) {
                    throw new SearchConsoleException('Choose an exact URL or --batch, not both.');
                }
                $limit = filter_var($this->option('limit') ?? $settings->batchSize(), FILTER_VALIDATE_INT);
                if ($limit === false || $limit < 1 || $limit > 50) {
                    throw new SearchConsoleException('Choose a batch limit between 1 and 50.');
                }
                $eligible = $service->discover();
                $this->info("Eligible URLs discovered: {$eligible}.");
                foreach ($service->dueUrls($limit) as $candidate) {
                    $service->inspect($candidate);
                    $count++;
                }
                $this->info("Inspections stored: {$count}. Local daily budget remaining: " . $service->remaining());
            } elseif (is_string($url) && $url !== '') {
                $result = $service->inspect($url);
                $this->info('Google verdict: ' . $result->status() . '. Snapshot stored.');
            } else {
                throw new SearchConsoleException('Provide an exact URL or --batch.');
            }

            return self::SUCCESS;
        } catch (SearchConsoleException $exception) {
            $this->error($exception->getMessage() . " Successful batch inspections so far: {$count}.");
        } catch (\Throwable) {
            $this->error('Inspection failed. Check migrations, configuration and source providers. Earlier successful snapshots are preserved.');
        }

        return self::FAILURE;
    }
}
