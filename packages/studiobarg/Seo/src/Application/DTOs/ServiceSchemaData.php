<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class ServiceSchemaData
{


    public function __construct(
        public string $serviceId,
        public string $slug,
        public string $name,
        public string $description,
        public array $images,
        public ?float $price,
        public bool $isAvailable,
        public ?array $geo,
    ) {
    }
}
