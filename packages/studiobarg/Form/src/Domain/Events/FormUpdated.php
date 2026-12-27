<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Events;

/**
 * Domain Event dispatched when a Form structure, field, or translation is updated.
 * Triggers surgical cache invalidation.
 */
final class FormUpdated
{
    public function __construct(
        public readonly string $formId,
        public readonly ?string $formSlug = null
    ) {
    }
}

