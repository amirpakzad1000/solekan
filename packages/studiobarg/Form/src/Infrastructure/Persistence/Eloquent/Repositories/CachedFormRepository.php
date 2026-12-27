<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories;

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Lazy, locale-independent structure cache. No tag support or Redis dependency.
 * Generation keys invalidate ID, slug aliases, and all translations together.
 */
class CachedFormRepository implements FormCacheRepositoryInterface
{
    private ?string $generation = null;
    private array $memo = [];
    private bool $cacheUnavailable = false;

    public function __construct(
        private readonly ?CacheRepository $cache = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    private function getCache(): CacheRepository
    {
        return $this->cache ?? Cache::store();
    }

    private function configValue(string $key, mixed $default): mixed
    {
        try {
            return config($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    private function generationKey(): string
    {
        return (string) $this->configValue('form.cache.prefix', 'forms') . ':v2:generation';
    }

    private function enabled(): bool
    {
        return (bool) $this->configValue('form.cache.enabled', true);
    }

    private function inTransaction(): bool
    {
        return function_exists('app') && app()->bound('db') && DB::transactionLevel() > 0;
    }

    public function getById(string $id): ?EloquentForm
    {
        return $this->remember('id:' . hash('sha256', $id), fn () => $this->query()->whereKey($id)->first());
    }

    public function getBySlug(string $slug, ?string $locale = null): ?EloquentForm
    {
        $slug = strtolower(trim($slug));
        $alternate = str_contains($slug, '-') ? str_replace('-', '_', $slug) : str_replace('_', '-', $slug);

        return $this->remember('slug:' . hash('sha256', $slug), function () use ($slug, $alternate): ?EloquentForm {
            // Exact slug wins if both underscore and dash variants exist.
            return $this->query()
                ->whereIn('slug', array_unique([$slug, $alternate]))
                ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [$slug])
                ->first();
        });
    }

    public function invalidate(string $id, ?string $slug = null): void
    {
        $this->flush();
    }

    public function flush(): void
    {
        $this->memo = [];
        $this->generation = null;

        if (! $this->enabled()) {
            return;
        }

        // Do not publish uncommitted state or a generation that readers can repopulate
        // before the transaction commits.
        if ($this->inTransaction()) {
            DB::afterCommit(fn () => $this->flush());

            return;
        }

        try {
            $this->getCache()->forever($this->generationKey(), bin2hex(random_bytes(16)));
            $this->cacheUnavailable = false;
        } catch (\Throwable $e) {
            $this->cacheUnavailable = true;
            $this->logger?->warning('Form cache invalidation unavailable.', ['type' => $e::class]);
        }
    }

    private function remember(string $key, Closure $load): ?EloquentForm
    {
        if (! $this->enabled() || $this->inTransaction()) {
            return $load();
        }
        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }

        $cacheKey = null;
        if (! $this->cacheUnavailable) {
            try {
                $this->generation ??= $this->getCache()->rememberForever(
                    $this->generationKey(), static fn () => bin2hex(random_bytes(16))
                );
                $cacheKey = $this->generationKey() . ':' . $this->generation . ':' . $key;
                $cached = $this->getCache()->get($cacheKey);
                if ($cached instanceof EloquentForm) {
                    return $this->memo[$key] = $cached;
                }
            } catch (\Throwable $e) {
                $this->cacheUnavailable = true;
                $cacheKey = null;
                $this->logger?->warning('Form cache unavailable; using database.', ['type' => $e::class]);
            }
        }

        // Only successful database results enter the shared cache. Missing URLs
        // are memoized for this request, not persisted as unbounded cache entries.
        $result = $load();
        if ($cacheKey !== null && $result !== null) {
            try {
                $this->getCache()->put($cacheKey, $result, max(1, (int) $this->configValue('form.cache.ttl', 86400)));
            } catch (\Throwable) {
                $this->cacheUnavailable = true;
            }
        }

        return $this->memo[$key] = $result;
    }

    private function query(): \Illuminate\Database\Eloquent\Builder
    {
        return EloquentForm::query()
            ->where('is_active', true)
            ->with(['translations', 'activeFields', 'activeFields.translations']);
    }
}
