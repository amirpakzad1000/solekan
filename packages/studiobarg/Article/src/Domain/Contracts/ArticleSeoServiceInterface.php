<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleSeoServiceInterface
{
    public function renderMeta(object $model): string;

    /**
     * @param array<string, mixed> $routeParams
     * @return array<string, string>
     */
    public function buildHreflangUrls(string $routeName, array $routeParams = []): array;
}
