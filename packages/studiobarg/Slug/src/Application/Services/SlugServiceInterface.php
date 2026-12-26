<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Services;

use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Domain\Entities\Slug;

interface SlugServiceInterface
{
    public function generate(SlugDTO $dto): Slug;

    public function update(SlugDTO $dto): Slug;

    public function findByPath(string $path): ?Slug;

    public function findByModel(string $modelType, string|int $modelId, string $locale): ?Slug;

    public function resolveRedirect(string $path): ?string;

    public function deleteByModel(string $modelType, string|int $modelId): void;
}
