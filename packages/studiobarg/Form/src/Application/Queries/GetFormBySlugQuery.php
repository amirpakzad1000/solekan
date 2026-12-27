<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Queries;

/**
 * Query to retrieve a Form structure by slug.
 */
final class GetFormBySlugQuery
{
    public function __construct(
        public readonly string $slug,
        public readonly ?string $locale = null,
    ) {
    }
}
