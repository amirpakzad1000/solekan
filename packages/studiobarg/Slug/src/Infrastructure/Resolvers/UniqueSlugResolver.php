<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Resolvers;

use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugValue;

final class UniqueSlugResolver
{
    public function __construct(
        private readonly SlugRepositoryInterface $repository,
    ) {}

    public function resolve(SlugValue $value, SlugLocale $locale, ?string $excludeSlugId = null): SlugValue
    {
        $base = $value->toString();
        $attempt = $base;
        $counter = 1;
        $reserved = $this->getReservedSlugs();

        while ($this->isReserved($attempt, $reserved) || $this->repository->existsBySlug($attempt, $locale->toString(), $excludeSlugId)) {
            $attempt = "{$base}-{$counter}";
            $counter++;
        }

        return new SlugValue($attempt);
    }

    /**
     * @return list<string>
     */
    private function getReservedSlugs(): array
    {
        try {
            if (function_exists('config')) {
                $items = config('slug.reserved_slugs', []);
                if (is_array($items)) {
                    return array_values(array_filter(array_map(
                        static fn (mixed $item): string => strtolower(trim((string) $item, "/ \t\n\r\0\x0B")),
                        $items
                    )));
                }
            }
        } catch (\Throwable) {
        }

        return ['admin', 'api', 'login', 'logout', 'register'];
    }

    /**
     * @param list<string> $reserved
     */
    private function isReserved(string $slug, array $reserved): bool
    {
        $normalized = strtolower(trim($slug, '/'));
        $leaf = str_contains($normalized, '/') ? substr($normalized, (int) strrpos($normalized, '/') + 1) : $normalized;

        return in_array($normalized, $reserved, true) || in_array($leaf, $reserved, true);
    }
}
