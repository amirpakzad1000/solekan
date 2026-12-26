<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\Slug\Application\Commands\BulkGenerateSlugCommand;
use Studiobarg\Slug\Application\Handlers\BulkGenerateSlugHandler;

class GenerateSlugsCommand extends Command
{
    protected $signature = 'slug:generate
                            {model : Full class name of the model}
                            {--locale=fa : Locale}
                            {--ids= : Comma separated model IDs (optional)}';

    protected $description = 'Generate slugs for a given model';

    public function handle(BulkGenerateSlugHandler $handler): int
    {
        $modelType = (string) $this->argument('model');
        $locale = (string) $this->option('locale');
        $idsOption = $this->option('ids');

        if (is_string($idsOption) && $idsOption !== '') {
            $ids = array_values(array_filter(array_map('trim', explode(',', $idsOption))));
        } else {
            $ids = array_map('strval', app($modelType)::pluck('id')->toArray());
        }

        $this->info('Generating slugs for ' . count($ids) . ' models...');

        $handler->handle(new BulkGenerateSlugCommand(
            modelType: $modelType,
            modelIds: $ids,
            locale: $locale,
        ));

        $this->info('Done! Jobs dispatched to queue.');

        return self::SUCCESS;
    }
}
