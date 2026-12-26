<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

use Studiobarg\Seo\Application\DTOs\ContentSeoState;

/** Optional capability for contexts with authoritative localized content state. */
interface ContentSeoStateProviderInterface
{
    /** @return iterable<ContentSeoState> */
    public function states(?string $locale = null, bool $publicOnly = true, bool $includeSchema = false): iterable;
}
