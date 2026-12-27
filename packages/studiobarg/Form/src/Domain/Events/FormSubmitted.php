<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Events;

/**
 * Domain Event dispatched immediately after a form submission is persisted to the database.
 * Used by async queued listeners for notification emails and background integrations.
 */
final class FormSubmitted
{
    public function __construct(
        public readonly string $submissionId,
        public readonly string $formId
    ) {
    }
}

