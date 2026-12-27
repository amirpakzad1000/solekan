<?php


declare(strict_types=1);

namespace Studiobarg\Service\Application\DTO;

class ServicePlanDTO
{
    public function __construct(
        public readonly float  $price,
        public readonly ?float $discountedPrice,
        public readonly string $billingCycle,
        public readonly bool   $isActive,
        public readonly bool   $isContactForPrice,
        public readonly bool   $isRecommended,
        public readonly array  $translations, // شامل کلیدهای fa و en و آرایه features آن‌ها
        public readonly ?int $id = null
    )
    {
    }
}
