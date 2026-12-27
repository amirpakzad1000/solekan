<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Contracts;

use Studiobarg\SeoMonitor\Domain\Entities\Alert;

interface AlertRepositoryInterface
{
    public function save(Alert $alert): void;

    public function findById(string $id): ?Alert;

    /**
     * @return array<Alert>
     */
    public function findAll(int $limit = 100): array;

    /**
     * @return array<Alert>
     */
    public function findRecent(int $limit = 50): array;

    /**
     * @return array<Alert>
     */
    public function findBySeoable(string $seoableType, string $seoableId): array;

    public function deleteOlderThan(\DateTimeImmutable $date): void;
}
