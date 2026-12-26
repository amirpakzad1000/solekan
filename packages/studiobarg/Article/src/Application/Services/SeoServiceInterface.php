<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

/**
 * Application-level contract for persisting SEO metadata for Articles.
 *
 * Infrastructure implementation must use the shared Seo module.
 */
interface SeoServiceInterface
{
    public function handleSeo(string $articleId, array $seoData): void;
}

