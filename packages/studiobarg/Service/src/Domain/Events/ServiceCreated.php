<?php

namespace Studiobarg\Service\Domain\Events;

use Studiobarg\Service\Domain\Entities\Service;

class ServiceCreated
{
    public function __construct(
        public readonly Service $service,
        public readonly string    $serviceId,
        public readonly string    $title,
        public readonly string    $locale,
        public readonly \DateTime $createdAt,
    ) {
    }

    /**
     * Get the service ID
     */
    public function getServiceId(): ?string
    {
        return $this->service->getId();
    }

    /**
     * Get the service slug
     */
    public function getServiceSlug(): string
    {
        return $this->service->getSlug()->getValue();
    }
}

