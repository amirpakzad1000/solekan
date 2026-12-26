<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;

final class RebuildReadModelsCommand extends Command
{
    protected $signature = 'seo:rebuild-read-models';

    protected $description = 'Rebuild SEO read models cache';

    public function handle(SeoRepositoryInterface $repository, ?SeoableResolverInterface $resolver = null): int
    {
        $this->info('Rebuilding SEO read models cache...');

        $contexts = [];
        if ($resolver !== null) {
            foreach ($resolver->registered() as $alias => $definition) {
                $contexts[] = (string) ($definition['context'] ?? $alias);
            }
        }
        if ($contexts === []) {
            $contexts = array_map(static fn ($k): string => (string) $k, array_keys((array) config('seo.seoables', [])));
        }
        $contexts = array_values(array_unique(array_merge($contexts, (array) config('seo.contexts', ['page', 'article', 'category', 'service', 'portfolio', 'tag', 'landing']))));

        $total = 0;

        foreach ($contexts as $context) {
            $seoMetas = $repository->findAllForSitemap($context, true);

            foreach ($seoMetas as $seoMeta) {
                $cacheKey = "seo:page:{$context}:{$seoMeta->slug()}";
                Cache::forget($cacheKey);
                $total++;
            }
        }

        $this->info("Cleared cache for {$total} SEO entries.");

        return Command::SUCCESS;
    }
}

