<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class DebugSeoDataCommand extends Command
{
    protected $signature = 'seo:debug';

    protected $description = 'Debug SEO data in database';

    public function handle(): int
    {
        $this->info('=== SEO Database Debug ===');
        $this->newLine();

        $total = EloquentSeoMeta::count();
        $this->info("Total SEO records: {$total}");
        $this->newLine();

        if ($total === 0) {
            $this->warn('No SEO records found!');
            return Command::SUCCESS;
        }

        $this->info('SEO records by context:');
        $contexts = EloquentSeoMeta::selectRaw('context, count(*) as count')
            ->groupBy('context')
            ->get();

        foreach ($contexts as $ctx) {
            $this->line("  - {$ctx->context}: {$ctx->count}");
        }

        $this->newLine();
        $this->info('Sample SEO records:');
        $samples = EloquentSeoMeta::select('id', 'context', 'slug', 'seoable_type', 'is_active')
            ->limit(10)
            ->get();

        $this->table(
            ['ID', 'Context', 'Slug', 'Seoable Type', 'Active'],
            $samples->map(fn($seo) => [
                substr($seo->id, 0, 8) . '...',
                $seo->context,
                $seo->slug,
                class_basename($seo->seoable_type),
                $seo->is_active ? 'Yes' : 'No'
            ])
        );

        return Command::SUCCESS;
    }
}
