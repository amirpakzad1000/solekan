<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\Seo\Application\Services\SeoApplicationService;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;

final class GenerateSeoForEntitiesCommand extends Command
{
    protected $signature = 'seo:generate-for-entities
                           {--type=all : Configured seoable alias (e.g. service|portfolio|article|all)}
                           {--limit= : Limit number of entities to process}
                           {--force : Force regenerate even if SEO exists}';

    protected $description = 'Generate SEO metadata for configured seoable entities';

    public function handle(
        SeoableResolverInterface $seoableResolver,
        SeoApplicationService $seoApplicationService,
        SeoRepositoryInterface $repository,
    ): int {
        $type = (string) $this->option('type');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $force = (bool) $this->option('force');

        $definitions = $seoableResolver->registered();
        $targets = $type === 'all' ? $definitions : (isset($definitions[$type]) ? [$type => $definitions[$type]] : []);

        if ($targets === []) {
            $this->error("No configured seoable entities matched type [{$type}].");
            return Command::FAILURE;
        }

        foreach ($targets as $alias => $definition) {
            $modelClass = isset($definition['model']) ? (string) $definition['model'] : '';
            if ($modelClass === '' || !class_exists($modelClass)) {
                $this->warn("Skipping [{$alias}]: model class is missing or not installed.");
                continue;
            }

            $this->info("Processing [{$alias}]...");
            $query = $modelClass::query();
            if ($limit !== null) {
                $query->limit($limit);
            }

            $items = $query->get();
            if ($items->isEmpty()) {
                $this->warn("No records found for [{$alias}].");
                continue;
            }

            $created = 0;
            $failed = 0;
            foreach ($items as $item) {
                try {
                    if (!$force) {
                        $existing = $repository->findBySeoable((string) $item->getKey(), $item->getMorphClass());
                        if ($existing !== null) {
                            continue;
                        }
                    }

                    $seoApplicationService->saveSeoForModel($item, []);
                    $created++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->error("Failed for {$alias} [{$item->getKey()}]: {$e->getMessage()}");
                }
            }

            $this->info("Processed [{$alias}]: {$created} synced, {$failed} failed.");
        }

        return Command::SUCCESS;
    }
}
