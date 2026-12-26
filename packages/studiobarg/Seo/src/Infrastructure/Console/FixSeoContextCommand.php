<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class FixSeoContextCommand extends Command
{
    protected $signature = 'seo:fix-context {--dry-run : Preview changes without applying}';

    protected $description = 'Fix incorrect SEO context values based on seoable_type';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('🔍 Analyzing SEO context mismatches...');
        $this->newLine();

        $fixes = [
            [
                'pattern' => '%Service%',
                'old_context' => 'page',
                'new_context' => 'service',
                'description' => 'Service entities'
            ],

            [
                'pattern' => '%Portfolio%',
                'old_context' => 'page',
                'new_context' => 'portfolio',
                'description' => 'Portfolio entities'
            ],
        ];

        $totalFixed = 0;

        foreach ($fixes as $fix) {
            $records = EloquentSeoMeta::where('seoable_type', 'like', $fix['pattern'])
                ->where('context', $fix['old_context'])
                ->get();

            $count = $records->count();

            if ($count > 0) {
                $this->info("Found {$count} records: {$fix['description']}");
                $this->line("  Old context: {$fix['old_context']} → New context: {$fix['new_context']}");

                if (!$dryRun) {
                    foreach ($records as $record) {
                        $record->context = $fix['new_context'];
                        $record->save();
                    }
                    $this->info("  ✓ Updated {$count} records");
                } else {
                    $this->warn("  [DRY RUN] Would update {$count} records");
                }

                $this->newLine();
                $totalFixed += $count;
            }
        }

        if ($totalFixed === 0) {
            $this->info('✓ No context mismatches found!');
        } else {
            if ($dryRun) {
                $this->warn("Would fix {$totalFixed} records in total");
                $this->info('Run without --dry-run to apply changes');
            } else {
                $this->info("✅ Fixed {$totalFixed} records in total");
            }
        }

        return Command::SUCCESS;
    }
}
