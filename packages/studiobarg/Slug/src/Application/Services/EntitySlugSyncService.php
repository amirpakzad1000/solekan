<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Services;

use Psr\Log\LoggerInterface;
use Studiobarg\Slug\Application\Commands\GenerateSlugCommand;
use Studiobarg\Slug\Application\Commands\UpdateSlugCommand;
use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Handlers\GenerateSlugHandler;
use Studiobarg\Slug\Application\Handlers\UpdateSlugHandler;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

/**
 * Generic, module-agnostic slug lifecycle orchestration service.
 * Consuming modules (Article, Service, Portfolio, Category, etc.) delegate to this service
 * from their own listeners without coupling Slug to any external feature module.
 */
final readonly class EntitySlugSyncService
{
    public function __construct(
        private GenerateSlugHandler $generateHandler,
        private UpdateSlugHandler $updateHandler,
        private SlugRepositoryInterface $slugRepository,
        private ?LoggerInterface $logger = null,
    ) {}

    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, string> $patternVariables
     */
    public function syncCreated(
        string $modelType,
        string $modelId,
        array $translations,
        string $patternType,
        array $patternVariables = [],
        int $maxRetries = 3,
        int $retryDelaySeconds = 0,
    ): void {
        foreach ($translations as $locale => $translation) {
            if (!is_string($locale) || !is_array($translation)) {
                continue;
            }

            $title = (string) ($translation['title'] ?? $translation['name'] ?? '');
            $customSlug = (string) ($translation['slug'] ?? '');
            $source = $customSlug !== '' ? $customSlug : $title;

            if (trim($source) === '') {
                continue;
            }

            if ($this->slugRepository->findByModel($modelType, $modelId, $locale) !== null) {
                continue;
            }

            $this->runWithRetry(function () use ($source, $locale, $modelType, $modelId, $patternType, $patternVariables): void {
                $this->generateHandler->handle(new GenerateSlugCommand(
                    dto: new SlugDTO(
                        source: mb_substr($source, 0, 250),
                        locale: $locale,
                        modelType: $modelType,
                        modelId: $modelId,
                        patternType: $patternType,
                        patternVariables: $patternVariables,
                    )
                ));
            }, $modelType, $modelId, $locale, $maxRetries, $retryDelaySeconds);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, array<string, mixed>> $oldTranslations
     * @param array<string, string> $patternVariables
     */
    public function syncUpdated(
        string $modelType,
        string $modelId,
        array $translations,
        array $oldTranslations,
        string $patternType,
        array $patternVariables = [],
        int $maxRetries = 3,
        int $retryDelaySeconds = 0,
    ): void {
        foreach ($translations as $locale => $translation) {
            if (!is_string($locale) || !is_array($translation)) {
                continue;
            }

            $newTitle = (string) ($translation['title'] ?? $translation['name'] ?? '');
            $oldTitle = (string) ($oldTranslations[$locale]['title'] ?? $oldTranslations[$locale]['name'] ?? '');
            $newSlug = (string) ($translation['slug'] ?? '');

            if ($newTitle === '' && $newSlug === '') {
                continue;
            }

            if ($newTitle === $oldTitle && $newSlug === '') {
                continue;
            }

            $source = $newSlug !== '' ? $newSlug : $newTitle;

            $this->runWithRetry(function () use ($source, $locale, $modelType, $modelId, $patternType, $patternVariables): void {
                $existing = $this->slugRepository->findByModel($modelType, $modelId, $locale);
                $dto = new SlugDTO(
                    source: mb_substr($source, 0, 250),
                    locale: $locale,
                    modelType: $modelType,
                    modelId: $modelId,
                    patternType: $patternType,
                    patternVariables: $patternVariables,
                );

                if ($existing === null) {
                    $this->generateHandler->handle(new GenerateSlugCommand($dto));
                } else {
                    $this->updateHandler->handle(new UpdateSlugCommand($dto));
                }
            }, $modelType, $modelId, $locale, $maxRetries, $retryDelaySeconds);
        }
    }

    /**
     * @param list<string> $locales
     */
    public function deactivateForEntity(string $modelType, string $modelId, array $locales = []): void
    {
        if ($locales === []) {
            $locales = (array) config('slug.locales', ['fa', 'en']);
        }

        foreach ($locales as $locale) {
            try {
                $slug = $this->slugRepository->findByModel($modelType, $modelId, (string) $locale);
                if ($slug === null) {
                    continue;
                }

                $slug->deactivate();
                $this->slugRepository->save($slug);
            } catch (\Throwable $e) {
                $this->logger?->error('[EntitySlugSyncService] Failed to deactivate slug', [
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                    'locale' => $locale,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function deleteForEntity(string $modelType, string $modelId): void
    {
        try {
            $slugs = $this->slugRepository->findAllByModel($modelType, $modelId);
            foreach ($slugs as $slug) {
                if ($slug->getId() !== null) {
                    $this->slugRepository->delete($slug->getId());
                }
            }
        } catch (\Throwable $e) {
            $this->logger?->error('[EntitySlugSyncService] Failed to delete slugs', [
                'model_type' => $modelType,
                'model_id' => $modelId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function runWithRetry(
        callable $callback,
        string $modelType,
        string $modelId,
        string $locale,
        int $maxRetries,
        int $retryDelaySeconds,
    ): void {
        $attempts = 0;

        while ($attempts < $maxRetries) {
            try {
                $callback();
                return;
            } catch (\Throwable $e) {
                $attempts++;
                if ($attempts >= $maxRetries) {
                    $this->logger?->error('[EntitySlugSyncService] Failed after retries', [
                        'model_type' => $modelType,
                        'model_id' => $modelId,
                        'locale' => $locale,
                        'attempts' => $attempts,
                        'error' => $e->getMessage(),
                    ]);
                    return;
                }

                if ($retryDelaySeconds > 0) {
                    sleep($retryDelaySeconds);
                }
            }
        }
    }
}
