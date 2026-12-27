<?php
// Studiobarg/Service/Domain/Events/ServiceUpdated.php

declare(strict_types=1);

namespace Studiobarg\Service\Domain\Events;

final class ServiceUpdated
{
    public function __construct(
        public readonly string    $serviceId,
        public readonly string    $title,
        public readonly string    $locale,
        public readonly string    $oldTitle,
        public readonly \DateTime $updatedAt,
    ) {}
}
