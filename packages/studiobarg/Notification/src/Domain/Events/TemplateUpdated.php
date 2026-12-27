<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Events;

use DateTimeImmutable;
use DateTimeInterface;

final class TemplateUpdated
{
    public function __construct(
        public readonly string $templateId,
        public readonly string $code,
        public readonly ?string $previousCode = null,
        public readonly DateTimeInterface $occurredAt = new DateTimeImmutable(),
    ) {}
}

