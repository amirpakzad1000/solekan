<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class PortfolioSeoSignals
{


    public function __construct(
        public string $propertyId,
        public string $slug,
        public bool $isActive,
        public int $photosCount,
        public int $descriptionLength,
        public bool $hasPrice,
        public bool $hasService,
        public string $status = 'published',
        public ?string $availabilityStatus = null,
        public ?string $expireAt = null
    ) {
    }

    public function isSold(): bool
    {
        if ($this->availabilityStatus !== null) {
            return in_array($this->availabilityStatus, ['sold', 'rented'], true);
        }
        return in_array($this->status, ['sold', 'rented'], true);
    }

    public function isExpired(): bool
    {
        if ($this->expireAt !== null) {
            $ts = is_numeric($this->expireAt) ? (int) $this->expireAt : strtotime($this->expireAt);
            return $ts !== false && $ts < time();
        }
        return $this->status === 'expired';
    }

    public function isInactive(): bool
    {
        return $this->isSold() || $this->isExpired();
    }
}
