<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Slug\Application\Services\EntitySlugSyncService;
use Studiobarg\Slug\Domain\Contracts\TransliteratorInterface;
use Studiobarg\Slug\Domain\Enums\SlugStatus;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Infrastructure\Models\SlugModel;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;

final class SlugModuleTeamSlugAdapter implements TeamSlugPortInterface
{
    public function __construct(
        private readonly EntitySlugSyncService $syncService,
        private readonly SlugRepositoryInterface $slugRepository,
        private readonly NullTeamSlugAdapter $fallback,
        private readonly ?TransliteratorInterface $transliterator = null,
    ) {}

    public function syncCreated(string $teamMemberId, array $translations): void
    {
        $this->syncService->syncCreated(
            modelType: 'team',
            modelId: $teamMemberId,
            translations: $translations,
            patternType: 'team',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }

    public function syncUpdated(string $teamMemberId, array $translations, array $oldTranslations): void
    {
        $this->syncService->syncUpdated(
            modelType: 'team',
            modelId: $teamMemberId,
            translations: $translations,
            oldTranslations: $oldTranslations,
            patternType: 'team',
            maxRetries: 3,
            retryDelaySeconds: 0,
        );
    }

    public function deactivate(string $teamMemberId): void
    {
        $this->syncService->deactivateForEntity('team', $teamMemberId);
    }

    public function delete(string $teamMemberId): void
    {
        $this->syncService->deleteForEntity('team', $teamMemberId);
    }

    public function findTeamMemberIdBySlug(string $slug, string $locale): ?string
    {
        $normalized = trim(rawurldecode($slug), '/');
        if ($normalized === '') {
            return null;
        }

        $record = SlugModel::query()
            ->where('model_type', 'team')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->where(function ($q) use ($normalized): void {
                $q->where('slug', $normalized)
                    ->orWhere('slug', 'like', '%/' . $normalized);
            })
            ->first();

        if ($record !== null) {
            return (string) $record->model_id;
        }

        return $this->fallback->findTeamMemberIdBySlug($normalized, $locale);
    }

    public function getActiveSlug(string $teamMemberId, string $locale): ?string
    {
        try {
            $slug = $this->slugRepository->findByModel('team', $teamMemberId, $locale);
            if ($slug !== null && $slug->getStatus() === SlugStatus::Active) {
                $raw = trim($slug->getValue()->toString(), '/');
                if ($raw !== '') {
                    $parts = array_values(array_filter(explode('/', $raw)));

                    return (string) (end($parts) ?: $raw);
                }
            }
        } catch (\Throwable) {
            // Fall back cleanly if slug lookup fails.
        }

        return $this->fallback->getActiveSlug($teamMemberId, $locale);
    }

    public function generateSlug(string $source, string $locale): string
    {
        try {
            if ($this->transliterator !== null) {
                $transliterated = $this->transliterator->transliterate($source, $locale);
                $generated = $this->fallback->generateSlug($transliterated, $locale);
                if ($generated !== '') {
                    return $generated;
                }
            }
        } catch (\Throwable) {
            // Fall through to deterministic fallback.
        }

        return $this->fallback->generateSlug($source, $locale);
    }
}
