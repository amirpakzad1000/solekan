<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\SeoMonitor\Application\Services\SeoActionException;
use Studiobarg\SeoMonitor\Application\Services\SeoActionService;

final class SeoActionRefreshCommand extends Command
{
    protected $signature = 'seo-monitor:actions:refresh';
    protected $description = 'Generate reviewed SEO action suggestions from saved data (no Google requests)';

    public function handle(SeoActionService $actions): int
    {
        try {
            $result = $actions->refresh();
            $this->info("Detected {$result['detected']} suggestions; {$result['created']} new actions.");
            foreach ($result['warnings'] as $warning) {
                $this->warn($warning);
            }
            return self::SUCCESS;
        } catch (SeoActionException $exception) {
            $this->error($exception->getMessage());
        } catch (\Throwable) {
            $this->error('Could not refresh the action center. Check database and module configuration.');
        }
        return self::FAILURE;
    }
}
