<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Contracts;

use Studiobarg\Slug\Domain\SlugContext;

/**
 * Builds a human-readable base string from entity context, to be slugified by SlugGeneratorInterface.
 * Domain contract; implementation is config-driven in Infrastructure.
 */
interface SlugPatternBuilderInterface
{
    /**
     * Build base string from context (e.g. "Apartment 120m Fereshteh Tehran").
     * Result is passed to SlugGeneratorInterface::slugify().
     */
    public function buildBaseString(SlugContext $context): string;
}
