<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;

final class SlugHistoryService
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository
    ) {
    }

    public function findRedirectUrl(string $oldSlug, string $context): ?string
    {
        $slugHistory = $this->repository->findSlugHistoryByOldSlug($oldSlug, $context);

        if ($slugHistory === null) {
            return null;
        }

        $seoMeta = $this->repository->findById($slugHistory->seoMetaId());

        if ($seoMeta === null) {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url', ''), '/');
        $path = $this->buildPath($seoMeta->context()->value, ltrim($seoMeta->slug(), '/'));
        $target = $baseUrl !== '' ? $baseUrl . $path : $path;

        return SeoUrlNormalizer::isSafeRedirectTarget($target) ? $target : null;
    }

    private function buildPath(string $context, string $slug): string
    {
        $seoables = (array) config('seo.seoables', []);
        foreach ($seoables as $alias => $definition) {
            if (($definition['context'] ?? $alias) === $context && !empty($definition['path_prefix'])) {
                return rtrim((string) $definition['path_prefix'], '/') . '/' . $slug;
            }
        }

        return match ($context) {
            'store' => "/store/products/{$slug}",
            'article' => "/articles/{$slug}",
            'category' => "/store/category/{$slug}",
            'brand' => "/store/brand/{$slug}",
            'page' => "/pages/{$slug}",
            'landing' => "/{$slug}",
            default => "/{$slug}",
        };
    }
}
