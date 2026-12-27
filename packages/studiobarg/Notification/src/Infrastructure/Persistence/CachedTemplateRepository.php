<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Studiobarg\Notification\Domain\Entities\NotificationTemplate;
use Studiobarg\Notification\Domain\Repositories\TemplateCacheRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Throwable;

/**
 * Low-write template cache, independent of cache tags and cache driver.
 * Generation keys invalidate aliases and lists together; old entries expire.
 */
final class CachedTemplateRepository implements TemplateCacheRepositoryInterface
{
    private const GENERATION = 'notification:templates:v2:generation';
    private const DEFAULT_TTL = 3600;

    public function __construct(
        private readonly TemplateRepositoryInterface $inner,
        private readonly ?CacheRepository $cache = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    private function store(): CacheRepository
    {
        return $this->cache ?? Cache::store();
    }

    private function inTransaction(): bool
    {
        try {
            return DB::transactionLevel() > 0;
        } catch (Throwable) {
            // Repository unit tests can use an injected store without a Laravel app.
            return false;
        }
    }

    private function option(string $key, mixed $default): mixed
    {
        try {
            return config('notification.cache.' . $key, $default);
        } catch (Throwable) {
            return $default;
        }
    }

    private function generation(): string
    {
        $store = $this->store();
        $value = $store->get(self::GENERATION);
        if (! is_string($value)) {
            $store->add(self::GENERATION, bin2hex(random_bytes(16)), 604800);
            $value = $store->get(self::GENERATION);
        }
        if (! is_string($value)) {
            throw new \RuntimeException('Template cache generation unavailable.');
        }
        return $value;
    }

    private function lookup(string $key, callable $load): mixed
    {
        if (! $this->option('enabled', true) || $this->inTransaction()) {
            return $load();
        }

        try {
            $key = 'notification:templates:v2:' . $this->generation() . ':' . $key;
            $cached = $this->store()->get($key);
            if ($cached !== null) {
                return $this->copy($cached);
            }
        } catch (Throwable $e) {
            $this->report('read', $e);
            return $load();
        }

        $value = $load();
        if ($value !== null) {
            try {
                $ttl = max(1, min(86400, (int) $this->option('template_ttl', self::DEFAULT_TTL)));
                $this->store()->put($key, $this->copy($value), $ttl);
            } catch (Throwable $e) {
                $this->report('write', $e);
            }
        }
        return $value;
    }

    private function copy(mixed $value): mixed
    {
        return is_array($value)
            ? array_map(static fn (NotificationTemplate $template) => clone $template, $value)
            : clone $value;
    }

    public function save(NotificationTemplate $template): void
    {
        $this->inner->save($template);
        $this->flushAll();
    }

    public function findById(string $id): ?NotificationTemplate
    {
        return $this->lookup('id:' . hash('sha256', $id), fn () => $this->inner->findById($id));
    }

    public function findByCode(string $code): ?NotificationTemplate
    {
        return $this->lookup('code:' . hash('sha256', $code), fn () => $this->inner->findByCode($code));
    }

    public function findActiveByCode(string $code): ?NotificationTemplate
    {
        return $this->lookup('active:' . hash('sha256', $code), fn () => $this->inner->findActiveByCode($code));
    }

    public function all(): array
    {
        return $this->lookup('all', fn () => $this->inner->all());
    }

    public function delete(string $id): void
    {
        $this->inner->delete($id);
        $this->flushAll();
    }

    public function invalidateTemplate(string $id, ?string $code = null): void
    {
        $this->flushAll();
    }

    public function flushAll(): void
    {
        if ($this->inTransaction()) {
            DB::afterCommit(fn () => $this->rotate());
        } else {
            $this->rotate();
        }
    }

    private function rotate(): void
    {
        try {
            $this->store()->put(self::GENERATION, bin2hex(random_bytes(16)), 604800);
        } catch (Throwable $e) {
            $this->report('invalidate', $e);
        }
    }

    private function report(string $operation, Throwable $e): void
    {
        $this->logger?->warning('Notification template cache unavailable.', ['operation' => $operation, 'exception_type' => $e::class]);
    }
}
