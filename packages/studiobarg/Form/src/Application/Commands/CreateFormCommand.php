<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Commands;

final class CreateFormCommand
{
    public function __construct(
        public readonly array $attributes,
        public readonly ?string $nameEn = null,
        public readonly ?string $settingsEn = null,
    ) {
    }
}
