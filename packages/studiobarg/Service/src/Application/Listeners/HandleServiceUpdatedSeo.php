<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegrationEvent;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final readonly class HandleServiceUpdatedSeo
{
    public function __construct(
        private SeoGeneratorService $seoGenerator,
        private UpdateSeoHandler $updateHandler,
        private CreateSeoHandler $createHandler,
        private SeoRepositoryInterface $seoRepository,
    ) {}

    public function handle(ServiceUpdatedIntegrationEvent $event): void
    {
        try {
            foreach ($event->translations as $locale => $translation) {
                if (!is_array($translation)) {
                    continue;
                }

                $title = trim((string) ($translation['title'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $description = (string) ($translation['short_description'] ?? $translation['description'] ?? '');
                $userMetaTitle = !empty($translation['meta_title']) ? trim((string) $translation['meta_title']) : null;
                $userMetaDesc = !empty($translation['meta_description']) ? trim((string) $translation['meta_description']) : null;
                $userKeywords = $translation['meta_keywords'] ?? $translation['keywords'] ?? [];
                $userRobots = !empty($translation['robots']) ? (string) $translation['robots'] : 'index,follow';
                $newSlug = !empty($translation['slug']) ? (string) $translation['slug'] : null;

                $metaTitle = $userMetaTitle ?: (string) $this->seoGenerator->generateMetaTitle(
                    'service',
                    ['title' => $title]
                );

                $metaDescription = $userMetaDesc ?: (string) $this->seoGenerator->generateMetaDescription(
                    'service',
                    ['title' => $title, 'description' => $description]
                );

                $existing = $this->seoRepository->findBySeoable(
                    $event->serviceId,
                    ServiceModel::class,
                    (string) $locale
                );

                $keywords = is_array($userKeywords)
                    ? $userKeywords
                    : array_filter(array_map('trim', explode(',', (string) $userKeywords)));

                if ($existing !== null) {
                    $dto = new UpdateSeoDto(
                        slug: $newSlug,
                        metaTitle: mb_substr($metaTitle, 0, 60),
                        metaDescription: mb_substr($metaDescription, 0, 160),
                        metaKeywords: $keywords,
                        robots: $userRobots,
                    );

                    $this->updateHandler->handle(new UpdateSeoCommand(
                        id: $existing->id(),
                        dto: $dto,
                    ));
                } else {
                    $slug = $newSlug ?: (string) $this->seoGenerator->generateSlug($title, 'service');
                    $dto = new CreateSeoDto(
                        seoableId: $event->serviceId,
                        seoableType: ServiceModel::class,
                        context: 'service',
                        slug: $slug,
                        metaTitle: mb_substr($metaTitle, 0, 60),
                        metaDescription: mb_substr($metaDescription, 0, 160),
                        metaKeywords: $keywords,
                        robots: $userRobots,
                        schemaType: 'Service',
                        sitemapPriority: 0.8,
                        sitemapChangefreq: 'weekly',
                        locale: (string) $locale,
                    );

                    $this->createHandler->handle(new CreateSeoCommand($dto));
                }
            }
        } catch (\Throwable $e) {
            Log::error('[HandleServiceUpdatedSeo] Failed to update/create SEO for service', [
                'serviceId' => $event->serviceId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
