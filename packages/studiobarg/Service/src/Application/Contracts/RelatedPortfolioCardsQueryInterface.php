<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Contracts;

/** Read-only integration. Service does not depend on Portfolio's models or repositories. */
interface RelatedPortfolioCardsQueryInterface
{
    /** @return list<array{id:string,title:string,url:string,image:?string}> */
    public function forService(string $serviceId, string $locale, int $limit = 3): array;

    /** Number of public localized portfolios linked to the service; null if unavailable. */
    public function countForService(string $serviceId, string $locale): ?int;
}
