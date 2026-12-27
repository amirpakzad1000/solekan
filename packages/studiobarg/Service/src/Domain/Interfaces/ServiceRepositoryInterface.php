<?php

declare(strict_types=1);

namespace Studiobarg\Service\Domain\Interfaces;

use Studiobarg\Service\Application\DTO\ServiceDTO;
use Studiobarg\Service\Domain\Entities\Service;

interface ServiceRepositoryInterface
{
    public function findById(string $id, bool $withTrashed = false): ?Service;

    public function create(string $serviceId, array $data): ServiceDTO;

    public function update(string $serviceId, array $data): ServiceDTO;

    public function softDelete(string $serviceId): void;

    public function forceDelete(string $serviceId): void;

    public function restore(string $serviceId): void;

    public function getTranslations(string $serviceId): array;

    public function findBySlug(string $slug): ?Service;
}
