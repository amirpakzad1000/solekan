<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Repositories;

use Studiobarg\Portfolio\Domain\Entities\Portfolio;
use Studiobarg\Portfolio\Domain\Entities\PortfolioSection;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioSlug;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioStatus;
use Studiobarg\Portfolio\Domain\ValueObjects\SectionType;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioTranslationModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class EloquentPortfolioRepository implements PortfolioRepositoryInterface
{
    public function findById(string $id): ?Portfolio
    {
        $model = PortfolioModel::with(['sections.translations', 'translations'])->find($id);

        if (!$model) {
            return null;
        }

        return $this->toDomainEntity($model);
    }

    public function findBySlug(PortfolioSlug|string $slug): ?Portfolio
    {
        $slugValue = $slug instanceof PortfolioSlug ? $slug->getValue() : (string) $slug;
        $slugRepo = app()->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            ? app(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            : null;

        if (!$slugRepo) {
            return null;
        }

        $locale = app()->getLocale() ?: config('app.locale', 'fa');
        $slugEntity = $slugRepo->findBySlug($slugValue, $locale);

        if (!$slugEntity) {
            $supportedLocales = config('locale.supported', ['fa', 'en']);
            foreach ($supportedLocales as $loc) {
                if ($loc !== $locale) {
                    $slugEntity = $slugRepo->findBySlug($slugValue, $loc);
                    if ($slugEntity) {
                        break;
                    }
                }
            }
        }

        if (!$slugEntity || $slugEntity->getModelType() !== 'portfolio') {
            return null;
        }

        return $this->findById($slugEntity->getModelId());
    }

    public function save(Portfolio $portfolio): Portfolio
    {
        if ($portfolio->getId() !== null) {
            return $this->updateExisting($portfolio);
        }

        return $this->createNew($portfolio);
    }

    public function delete(string $id): void
    {
        $model = PortfolioModel::find($id);

        if ($model) {
            $model->load('translations');
            $this->invalidateFrontCaches($model);
            $model->delete();
        }
    }

    public function restore(string $id): void
    {
        $model = PortfolioModel::withTrashed()->find($id);

        if ($model) {
            $model->restore();
            $model->load('translations');
            $this->invalidateFrontCaches($model);
        }
    }

    public function forceDelete(string $id): void
    {
        $model = PortfolioModel::withTrashed()->find($id);

        if ($model) {
            $model->load('translations');
            $this->invalidateFrontCaches($model);
            $model->clearMediaCollection('featured_image_large');
            $model->clearMediaCollection('featured_image_small');
            $model->clearMediaCollection('gallery');
            $model->clearMediaCollection('documents');
            $model->sections()->delete();
            if (PortfolioModel::serviceLinksEnabled()) {
                $model->services()->detach();
            }
            $model->forceDelete();
        }
    }

    // ─────────────────────────────────────────────
    // Private: Persistence Helpers
    // ─────────────────────────────────────────────

    private function createNew(Portfolio $portfolio): Portfolio
    {
        $primaryLocale = config('app.locale', 'fa');
        $translations  = $portfolio->getTranslations();
        $primaryTrans  = $translations[$primaryLocale] ?? reset($translations) ?: [];

        $model = PortfolioModel::create([
            'category_id' => $portfolio->getCategoryId(),
            'title'       => $primaryTrans['title'] ?? $portfolio->getTitle(),
            'description' => $primaryTrans['description'] ?? $portfolio->getDescription(),
            'client_name' => $primaryTrans['client_name'] ?? $portfolio->getClientName(),
            'project_url' => $portfolio->getProjectUrl(),
            'start_date'  => $portfolio->getStartDate()?->format('Y-m-d'),
            'end_date'    => $portfolio->getEndDate()?->format('Y-m-d'),
            'status'      => $portfolio->getStatus()->isActive(),
        ]);

        $this->syncTranslations($model, $translations);
        $this->syncSections($model, $portfolio->getSections());
        if (PortfolioModel::serviceLinksEnabled()) {
            $model->services()->sync($portfolio->getServiceIds());
        }

        $model->load(['sections.translations', 'translations']);

        return $this->toDomainEntity($model);
    }

    private function updateExisting(Portfolio $portfolio): Portfolio
    {
        $model = PortfolioModel::findOrFail($portfolio->getId());

        $primaryLocale = config('app.locale', 'fa');
        $translations  = $portfolio->getTranslations();
        $primaryTrans  = $translations[$primaryLocale] ?? reset($translations) ?: [];

        $model->update([
            'category_id' => $portfolio->getCategoryId(),
            'title'       => $primaryTrans['title'] ?? $portfolio->getTitle(),
            'description' => $primaryTrans['description'] ?? $portfolio->getDescription(),
            'client_name' => $primaryTrans['client_name'] ?? $portfolio->getClientName(),
            'project_url' => $portfolio->getProjectUrl(),
            'start_date'  => $portfolio->getStartDate()?->format('Y-m-d'),
            'end_date'    => $portfolio->getEndDate()?->format('Y-m-d'),
            'status'      => $portfolio->getStatus()->isActive(),
        ]);

        $this->syncTranslations($model, $translations);
        $this->syncSections($model, $portfolio->getSections());
        if (PortfolioModel::serviceLinksEnabled()) {
            $model->services()->sync($portfolio->getServiceIds());
        }

        $model->load(['sections.translations', 'translations']);

        // Invalidate front-end caches for this portfolio
        $this->invalidateFrontCaches($model);

        return $this->toDomainEntity($model);
    }

    /**
     * Flush all front-end cache entries that may reference this portfolio.
     * Keys mirror those used in EloquentFrontPortfolioRepository.
     */
    private function invalidateFrontCaches(PortfolioModel $model): void
    {
        $locales = ['fa', 'en'];

        foreach ($locales as $locale) {
            $slug = $model->getSlugForLocale($locale);
            if ($slug) {
                Cache::forget('portfolio.detail.' . $locale . '.' . $slug);
            }

            // related cache
            Cache::forget('portfolio.related.' . $locale . '.' . $model->id);

            // active list pages (clear first few pages conservatively)
            for ($page = 1; $page <= 5; $page++) {
                Cache::forget('portfolio.active.list.' . $locale . '.page.' . $page);
            }
        }
    }

    private function syncTranslations(PortfolioModel $model, array $translations): void
    {
        foreach ($translations as $locale => $data) {
            if (empty($data['title'])) {
                continue;
            }

            $model->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'title'            => $data['title'],
                    'client_name'      => $data['client_name'] ?? null,
                    'description'      => $data['description'] ?? null,
                    'meta_title'       => $data['meta_title'] ?? null,
                    'meta_description' => $data['meta_description'] ?? null,
                ]
            );
        }
    }

    private function syncSections(PortfolioModel $model, array $sections): void
    {
        $existingSectionIds = $model->sections()->pluck('id')->toArray();
        $incomingSectionIds = array_filter(
            array_map(fn(PortfolioSection $s) => $s->getId(), $sections),
            fn($id) => $id !== null
        );

        // Delete removed sections (cascade deletes their translations)
        $toDelete = array_diff($existingSectionIds, $incomingSectionIds);
        if (!empty($toDelete)) {
            PortfolioSectionModel::whereIn('id', $toDelete)->delete();
        }

        foreach ($sections as $section) {
            $sectionData = [
                'portfolio_id' => $model->id,
                'type'         => $section->getType()->getValue(),
                'image'        => $section->getImage(),
                'video_url'    => $section->getVideoUrl(),
                'metadata'     => $section->getMetadata(),
                'order'        => $section->getOrder(),
                'status'       => $section->getStatus(),
            ];

            if ($section->getId() !== null) {
                $sectionModel = PortfolioSectionModel::find($section->getId());
                if ($sectionModel) {
                    $sectionModel->update($sectionData);
                } else {
                    $sectionModel = PortfolioSectionModel::create($sectionData);
                }
            } else {
                $sectionModel = PortfolioSectionModel::create($sectionData);
            }

            // Sync translations for this section
            $this->syncSectionTranslations($sectionModel, $section->getTranslations());
        }
    }

    private function syncSectionTranslations(PortfolioSectionModel $sectionModel, array $translations): void
    {
        foreach ($translations as $locale => $data) {
            if (empty($data['title'])) {
                continue;
            }

            $sectionModel->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'title'       => $data['title'],
                    'content'     => $data['content'] ?? null,
                    'description' => $data['description'] ?? null,
                ]
            );
        }
    }

    // ─────────────────────────────────────────────
    // Private: Mapping Helpers
    // ─────────────────────────────────────────────

    private function toDomainEntity(PortfolioModel $model): Portfolio
    {
        // Primary locale for title/slug fallback
        $primaryLocale = config('app.locale', 'fa');
        $primaryTrans  = $model->translations->firstWhere('locale', $primaryLocale)
                         ?? $model->translations->first();

        $slugStr = $model->getSlugForLocale($primaryLocale);
        $portfolioSlug = null;
        if ($slugStr) {
            try {
                $portfolioSlug = PortfolioSlug::fromString($slugStr);
            } catch (\Throwable) {
                $portfolioSlug = null;
            }
        }

        $portfolio = new Portfolio(
            id: $model->id,
            slug: $portfolioSlug,
            title: $primaryTrans?->title ?? $model->title ?? '',
            description: $primaryTrans?->description ?? $model->description,
            clientName: $model->client_name,
            projectUrl: $model->project_url,
            startDate: $model->start_date
                ? new \DateTimeImmutable($model->start_date->format('Y-m-d'))
                : null,
            endDate: $model->end_date
                ? new \DateTimeImmutable($model->end_date->format('Y-m-d'))
                : null,
            status: $model->status
                ? PortfolioStatus::active()
                : PortfolioStatus::inactive(),
            serviceIds: PortfolioModel::serviceLinksEnabled() ? $model->services()->pluck('service_id')->toArray() : [],
            createdAt: new \DateTimeImmutable($model->created_at->toDateTimeString()),
            updatedAt: new \DateTimeImmutable($model->updated_at->toDateTimeString()),
            categoryId: $model->category_id,
        );

        // Load translations into entity
        foreach ($model->translations as $translation) {
            $portfolio->addTranslation($translation->locale, [
                'title'            => $translation->title,
                'slug'             => $model->getSlugForLocale($translation->locale) ?? '',
                'description'      => $translation->description,
                'meta_title'       => $translation->meta_title,
                'meta_description' => $translation->meta_description,
            ]);
        }

        $sections = $model->sections->map(function (PortfolioSectionModel $sectionModel) {
            return $this->toDomainSection($sectionModel);
        })->toArray();

        $portfolio->setSections($sections);

        return $portfolio;
    }

    private function toDomainSection(PortfolioSectionModel $model): PortfolioSection
    {
        $section = new PortfolioSection(
            id: $model->id,
            portfolioId: $model->portfolio_id,
            type: SectionType::fromString($model->type),
            image: $model->image,
            videoUrl: $model->video_url,
            metadata: $model->metadata,
            order: $model->order,
            status: $model->status,
        );

        // Load translations if already eager-loaded
        if ($model->relationLoaded('translations')) {
            foreach ($model->translations as $translation) {
                $section->addTranslation($translation->locale, [
                    'title'       => $translation->title,
                    'content'     => $translation->content,
                    'description' => $translation->description,
                ]);
            }
        }

        return $section;
    }
}
