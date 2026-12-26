<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;

final class RegenerateSitemapJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct()
    {
        $this->onQueue(config('seo.sitemap.auto_regenerate.queue', 'default'));
    }

    public function handle(SitemapGenerator $generator): void
    {
        if (!config('seo.sitemap.auto_regenerate.enabled', true)) {
            return;
        }

        $lockSeconds = min(
            (int) config('seo.sitemap.auto_regenerate.debounce_seconds', 60) + 30,
            300
        );
        $lock = Cache::lock('seo.sitemap.regenerate', $lockSeconds);

        if (!$lock->get()) {
            return;
        }

        try {
            $xml = $generator->generateLocaleSitemapIndex(true);
            \Illuminate\Support\Facades\Storage::disk('public')->put('sitemaps/sitemap.xml', $xml);
            \Illuminate\Support\Facades\Storage::disk('public')->put('sitemap.xml', $xml);
        } catch (\Throwable $e) {
            Log::warning('RegenerateSitemapJob failed: ' . $e->getMessage(), ['exception' => $e]);
            throw $e;
        } finally {
            $lock->release();
        }
    }

    public static function dispatchIfEnabled(): void
    {
        if (!config('seo.sitemap.auto_regenerate.enabled', true)) {
            return;
        }

        $delay = now()->addSeconds((int) config('seo.sitemap.auto_regenerate.debounce_seconds', 60));
        self::dispatch()->delay($delay);
    }
}
