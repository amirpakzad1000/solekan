<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetServicesList;

final readonly class GetServicesListQuery
{
    public function __construct(
        public string  $locale,
        public ?string $search = null,
        public ?string $categoryId = null,
        public array   $tagIds = [], // تغییر از ?array به array برای یکپارچگی بهتر
        public int     $perPage = 15
    ) {}
}
