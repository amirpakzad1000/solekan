<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

use Illuminate\Http\UploadedFile;

interface ArticleMediaResolverInterface
{
    /**
     * Resolve public WebP and fallback URLs for a given media item or raw URL.
     *
     * @return array{webpUrl: ?string, fallbackUrl: string, alt: string}
     */
    public function resolveMediaUrls(?string $mediaId, ?string $rawSrc = null, string $alt = '', string $conversion = 'public'): array;

    /**
     * Convert an uploaded image file into a full WebP asset and store it.
     *
     * @return array{url: string, path: string}
     */
    public function storeImageAsWebp(UploadedFile $file, string $directory = 'articles/content'): array;
}
