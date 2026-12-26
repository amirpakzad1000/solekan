<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Contracts;

/** Public links only; consuming modules do not need each other's Eloquent models. */
interface RelatedContentQueryInterface
{
    /** @return array{services:list<array{id:string,title:string,url:string}>,portfolios:list<array{id:string,title:string,url:string}>} */
    public function forArticle(string $articleId, string $locale, int $limit = 3): array;

    /** @return list<array{id:string,title:string,url:string}> */
    public function forService(string $serviceId, string $locale, int $limit = 3): array;

    /** @return list<array{id:string,title:string,url:string}> */
    public function forPortfolio(string $portfolioId, string $locale, int $limit = 3): array;
}
