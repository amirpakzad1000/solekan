<?php

namespace Studiobarg\Service\Domain\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Service\Domain\Entities\Service;

class ServiceDeleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public string $serviceId;
    public function __construct(
        string $serviceId,
        public readonly Service $service,
        public readonly bool $forceDelete = false
    ) {
        $this->serviceId = $serviceId;
    }

    /**
     * Get the service ID
     */
    public function getServiceId(): ?int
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

    /**
     * Check if this is a force delete
     */
    public function isForceDelete(): bool
    {
        return $this->forceDelete;
    }
}

