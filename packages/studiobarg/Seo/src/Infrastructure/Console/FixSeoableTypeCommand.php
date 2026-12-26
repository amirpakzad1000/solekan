<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Relations\Relation;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class FixSeoableTypeCommand extends Command
{
    protected $signature = 'seo:fix-seoable-type {--dry-run : Preview changes without applying}';

    protected $description = 'Update seo_meta.seoable_type from full class name to morph alias so relations load correctly';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $map = Relation::morphMap();
        if ($map === []) {
            $this->info('No morph map registered. Nothing to fix.');
            return Command::SUCCESS;
        }

        $this->info('Updating seo_meta.seoable_type to use morph aliases...');
        $this->newLine();

        $total = 0;
        foreach ($map as $alias => $class) {
            $updated = EloquentSeoMeta::where('seoable_type', $class)->count();
            if ($updated === 0) {
                continue;
            }
            $this->line("  {$alias}: {$updated} row(s) (seoable_type = " . class_basename($class) . ')');
            if (!$dryRun) {
                EloquentSeoMeta::where('seoable_type', $class)->update(['seoable_type' => $alias]);
            }
            $total += $updated;
        }

        if ($total === 0) {
            $this->info('✓ No rows needed updating.');
        } else {
            if ($dryRun) {
                $this->warn("Would update {$total} row(s). Run without --dry-run to apply.");
            } else {
                $this->info("✅ Updated {$total} row(s).");
            }
        }

        return Command::SUCCESS;
    }
}
