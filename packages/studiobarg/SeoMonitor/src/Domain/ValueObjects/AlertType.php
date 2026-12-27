<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\ValueObjects;

enum AlertType: string
{
    case SITEMAP_INTEGRITY_LEAK = 'sitemap_integrity_leak';
    case INVALID_JSONLD = 'invalid_jsonld';
    case THIN_CONTENT_INDEXED = 'thin_content_indexed';
    case CANONICAL_DRIFT_SPIKE = 'canonical_drift_spike';
    case INTERNAL_LINKS_MISSING = 'internal_links_missing';
    case GOOGLE_INDEX_EXCLUSION = 'google_index_exclusion';
    case GOOGLE_CANONICAL_MISMATCH = 'google_canonical_mismatch';
}
