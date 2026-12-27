<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Domain\Interfaces;

use Studiobarg\Portfolio\Domain\Entities\Portfolio;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioSlug;

interface PortfolioRepositoryInterface
{
    public function findById(string $id): ?Portfolio;

    public function findBySlug(PortfolioSlug|string $slug): ?Portfolio;

    public function save(Portfolio $portfolio): Portfolio;

    public function delete(string $id): void;

    public function restore(string $id): void;

    public function forceDelete(string $id): void;
}
