<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Contracts\TransliteratorInterface;
use Studiobarg\Slug\Domain\Ports\SluggableResolverInterface;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Infrastructure\Console\GenerateSlugsCommand;
use Studiobarg\Slug\Infrastructure\Persistence\EloquentSlugHistoryRepository;
use Studiobarg\Slug\Infrastructure\Persistence\EloquentSlugRepository;
use Studiobarg\Slug\Infrastructure\Resolvers\ConfigSluggableResolver;
use Studiobarg\Slug\Infrastructure\Services\SlugService;
use Studiobarg\Slug\Infrastructure\Transliterators\PersianTransliterator;

final class SlugServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/slug.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'slug');
        } elseif (file_exists(__DIR__ . '/../config/slug.php')) {
            $this->mergeConfigFrom(__DIR__ . '/../config/slug.php', 'slug');
        }

        $this->app->singleton(TransliteratorInterface::class, PersianTransliterator::class);
        $this->app->singleton(SluggableResolverInterface::class, ConfigSluggableResolver::class);
        $this->app->bind(SlugRepositoryInterface::class, EloquentSlugRepository::class);
        $this->app->bind(SlugHistoryRepositoryInterface::class, EloquentSlugHistoryRepository::class);
        $this->app->bind(SlugServiceInterface::class, SlugService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        if (config('slug.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/admin.php');
        }
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'slug');

        $this->bootRateLimiters();
        $this->registerPublishables();

        if ($this->app->runningInConsole()) {
            $this->commands([GenerateSlugsCommand::class]);
        }
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $configSource = file_exists(__DIR__ . '/../../config/slug.php')
            ? __DIR__ . '/../../config/slug.php'
            : __DIR__ . '/../config/slug.php';

        $this->publishes([
            $configSource => config_path('slug.php'),
        ], 'slug-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'slug-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/slug'),
        ], 'slug-lang');
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('slug-check', function (Request $request) {
            $config = (array) config('slug.rate_limits.check', []);
            $maxAttempts = (int) ($config['max_attempts'] ?? 60);
            $decaySeconds = (int) ($config['decay_seconds'] ?? 60);
            $decayMinutes = max(1, (int) ceil($decaySeconds / 60));

            $key = 'slug-check|ip:' . ($request->ip() ?? 'unknown');
            if ($request->user()) {
                $key .= '|user:' . (string) $request->user()->getAuthIdentifier();
            }

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($key);
        });
    }
}
