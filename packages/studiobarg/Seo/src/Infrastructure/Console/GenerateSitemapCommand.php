<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Console;

use Illuminate\Console\Command;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;

final class GenerateSitemapCommand extends Command
{
    protected $signature = 'seo:generate-sitemap {--active-only : Only include active SEO entries}';

    protected $description = 'Generate sitemap for all SEO contexts';

    public function handle(SitemapGenerator $generator): int
    {
        $this->info('Generating sitemaps...');

        $activeOnly = $this->option('active-only');
        
        // Generate locale-specific sitemaps
        $locales = (array) config('seo.locales', config('locale.supported', ['fa', 'en']));

        // Generate the main sitemap index
        $this->info('Generating sitemap index...');
        $indexXml = $generator->generateLocaleSitemapIndex($activeOnly, $locales);
        \Illuminate\Support\Facades\Storage::disk('public')->put('sitemaps/sitemap.xml', $indexXml);
        \Illuminate\Support\Facades\Storage::disk('public')->put('sitemap.xml', $indexXml);

        $this->info('Sitemaps generated successfully.');

        return Command::SUCCESS;
    }
}

