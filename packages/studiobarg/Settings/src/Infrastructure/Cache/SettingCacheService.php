<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class SettingCacheService implements SettingCacheInterface
{
    /** Raw records, independent of locale and current storage URL. Scoped to one request/job. */
    private array $memo = [];
    private ?string $generation = null;
    private array $resolved = [];
    private bool $cacheUnavailable = false;

    public function has(string $key): bool
    {
        $missing = new \stdClass();

        return $this->get($key, $missing) !== $missing;
    }

    public function get(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $snapshot = $this->canCache() ? $this->autoloadRecords() : [];
        $record = $snapshot[$key] ?? $this->remember('key.' . hash('sha256', $key), function () use ($key): array {
            $model = SettingModel::where('key', $key)->first();
            if ($model === null && str_contains($key, '.')) {
                [$group, $subKey] = explode('.', $key, 2);
                $model = SettingModel::where('group', $group)->where('key', $subKey)->first();
            }

            return $model?->getAttributes() ?? [];
        });

        return $record !== [] ? ($this->value($record, $locale) ?? $default) : $default;
    }

    public function getByGroup(string $group, ?string $locale = null): array
    {
        $records = $this->remember('group.' . hash('sha256', $group), fn () => $this->records(SettingModel::where('group', $group)->get()));

        return $this->values($records, $locale);
    }

    public function all(?string $locale = null): array
    {
        return $this->values($this->remember('all', fn () => $this->records(SettingModel::all())), $locale);
    }

    public function load(): array
    {
        return $this->values($this->autoloadRecords(), null);
    }

    public function forgetKey(string $key): void
    {
        $this->refresh();
    }

    public function forgetGroup(string $group): void
    {
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->memo = [];
        $this->resolved = [];
        $this->generation = null;

        if (! $this->canCache()) {
            return;
        }

        // Old snapshots expire by TTL. No scan of settings, groups, or languages.
        try {
            Cache::forever($this->generationKey(), (string) Str::uuid());
            $this->cacheUnavailable = false;
        } catch (\Throwable) {
            $this->cacheUnavailable = true;
            // Cache unavailability must not prevent a settings write.
        }
    }

    private function autoloadRecords(): array
    {
        return $this->remember('autoload', fn () => $this->records(SettingModel::where('autoload', true)->get()));
    }

    private function records(iterable $models): array
    {
        $result = [];
        foreach ($models as $model) {
            $result[$model->key] = $model->getAttributes();
        }

        return $result;
    }

    private function value(array $record, ?string $locale): mixed
    {
        $model = (new SettingModel())->newFromBuilder($record);
        if (! $this->canCache()) {
            return $model->getValue($locale);
        }

        $key = ($locale ?? app()->getLocale()) . ':' . $model->getKey();
        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $model->getValue($locale);
        }

        return $this->resolved[$key];
    }

    private function values(array $records, ?string $locale): array
    {
        $values = [];
        foreach ($records as $key => $record) {
            $values[$key] = $this->value($record, $locale);
        }

        return $values;
    }

    private function remember(string $key, Closure $query): array
    {
        // Never publish uncommitted settings to a shared cache.
        if (! $this->canCache()) {
            return $query();
        }
        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }

        $cacheKey = null;
        try {
            if (! $this->cacheUnavailable) {
                $this->generation ??= Cache::rememberForever($this->generationKey(), fn () => (string) Str::uuid());
                $cacheKey = $this->generationKey() . '.' . $this->generation . '.' . $key;
                $cached = Cache::get($cacheKey);
                if (is_array($cached)) {
                    return $this->memo[$key] = $cached;
                }
            }
        } catch (\Throwable) {
            $this->cacheUnavailable = true;
            $cacheKey = null;
            // Query directly when the configured cache store is offline.
        }

        // Database errors are deliberately not cached. The public helper can return its fallback.
        $result = $query();
        if ($cacheKey !== null && ($result !== [] || ! str_starts_with($key, 'key.'))) {
            try {
                Cache::put($cacheKey, $result, max(1, (int) config('settings.cache.ttl', 86400)));
            } catch (\Throwable) {
                $this->cacheUnavailable = true;
                // Request-local memo still works.
            }
        }

        return $this->memo[$key] = $result;
    }

    private function canCache(): bool
    {
        return (bool) config('settings.cache.enabled', true)
            && (new SettingModel())->getConnection()->transactionLevel() === 0;
    }

    private function generationKey(): string
    {
        return (string) config('settings.cache.prefix', 'settings') . '.v2.generation';
    }
}
