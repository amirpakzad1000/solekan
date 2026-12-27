<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Services;

use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;

final class SitemapIntegrityAnalyzer
{
    public function isSitemapLeak(AuditableSeoRecord $record): bool
    {
        // A page should not be included in the sitemap if it is marked as noindex
        return $record->shouldIncludeInSitemap && ! $record->shouldIndex;
    }
}
