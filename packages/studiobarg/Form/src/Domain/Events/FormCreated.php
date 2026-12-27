<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Events;

/**
 * Domain Event dispatched when a new Form is created.
 */
final class FormCreated
{
    public function __construct(
        public readonly string $formId,
        public readonly ?string $formSlug = null,
        public readonly ?string $name = null,
    ) {
    }
}
