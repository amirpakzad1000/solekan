<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetServiceDetail;

final readonly class GetServiceDetailQuery
{
    public function __construct(
        public string $serviceId,
        public array  $relations = ['translations', 'sections', 'plans.translations', 'category', 'seoMeta'],
    ) {}

    public static function forEdit(string $serviceId): self
    {
        return new self(
            serviceId: $serviceId,
            relations: ['translations', 'sections.media', 'sections.translations', 'plans.translations', 'slugs', 'seoMetas'],
        );
    }

    public static function forShow(string $serviceId): self
    {
        return new self(
            serviceId: $serviceId,
            relations: ['translations', 'category', 'seoMeta', 'sections', 'plans'],
        );
    }
}
