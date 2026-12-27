<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Commands;

final class UpdateFormFieldCommand
{
    public function __construct(
        public readonly string $formId,
        public readonly string $fieldId,
        public readonly array $attributes,
        public readonly ?string $labelEn = null,
        public readonly ?string $placeholderEn = null,
        public readonly ?string $helpTextEn = null,
        public readonly mixed $optionsEn = null,
    ) {
    }
}
