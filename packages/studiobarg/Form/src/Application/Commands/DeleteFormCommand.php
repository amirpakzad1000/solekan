<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Commands;

final class DeleteFormCommand
{
    public function __construct(
        public readonly string $formId,
    ) {
    }
}
