<?php

namespace Studiobarg\Article\Domain\Interfaces;

interface PortfolioProvider
{
    public function getPortfoliosByCategory(string $categoryId, int $limit = 6): array;
}

