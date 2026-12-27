<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\DTO;

class ServiceDetailDTO
{
    public function __construct(
        public readonly ServiceDTO $service,
        public readonly array $faqs,
        public readonly array $specialOffers,
        public readonly array $portfolios,
        /** @var \Studiobarg\Service\Infrastructure\Models\ServiceModel|null For media conversions */
        public readonly ?object $eloquentModel = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'service' => $this->service->toArray(),
            'faqs' => $this->faqs,
            'special_offers' => $this->specialOffers,
            'portfolios' => $this->portfolios,
        ];
    }
}

