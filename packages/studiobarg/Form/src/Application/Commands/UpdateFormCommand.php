<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Commands;

final class UpdateFormCommand
{
    public function __construct(
        public readonly string $formId,
        public readonly array $attributes,
        public readonly ?string $nameEn = null,
        public readonly ?string $settingsEn = null,
    ) {
    }
}
