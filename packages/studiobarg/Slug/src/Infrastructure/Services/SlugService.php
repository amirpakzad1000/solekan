<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Services;

use Studiobarg\Slug\Application\Commands\GenerateSlugCommand;
use Studiobarg\Slug\Application\Commands\UpdateSlugCommand;
use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Handlers\GenerateSlugHandler;
use Studiobarg\Slug\Application\Handlers\UpdateSlugHandler;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

class SlugService implements SlugServiceInterface
{
    public function __construct(
        private readonly GenerateSlugHandler $generateHandler,
        private readonly UpdateSlugHandler $updateHandler,
        private readonly SlugRepositoryInterface $slugRepository,
        private readonly SlugHistoryRepositoryInterface $historyRepository,
    ) {}

    public function generate(SlugDTO $dto): Slug
    {
        return $this->generateHandler->handle(new GenerateSlugCommand($dto));
    }

    public function update(SlugDTO $dto): Slug
    {
        return $this->updateHandler->handle(new UpdateSlugCommand($dto));
    }

    public function findByPath(string $path): ?Slug
    {
        return $this->slugRepository->findByPath($path);
    }

    public function findByModel(string $modelType, string|int $modelId, string $locale): ?Slug
    {
        return $this->slugRepository->findByModel($modelType, $modelId, $locale);
    }

    public function resolveRedirect(string $path): ?string
    {
        if (!config('slug.history.enabled', true)) {
            return null;
        }

        $history = $this->historyRepository->findByOldPath($path);
        if (!$history) {
            return null;
        }

        $target = ltrim($history->getNewSlug(), '/');

        return self::isSafeRelativePath($target) ? $target : null;
    }

    public function deleteByModel(string $modelType, string|int $modelId): void
    {
        $slugs = $this->slugRepository->findAllByModel($modelType, $modelId);

        foreach ($slugs as $slug) {
            if ($slug->getId() !== null) {
                $this->slugRepository->delete($slug->getId());
            }
        }
    }

    public static function isSafeRelativePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        // Reject schemes (http:, https:, javascript:, etc.), protocol-relative //, backslashes, or control chars
        if (preg_match('#^(https?:)?//#i', $path) || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return false;
        }

        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $path)) {
            return false;
        }

        return true;
    }
}
