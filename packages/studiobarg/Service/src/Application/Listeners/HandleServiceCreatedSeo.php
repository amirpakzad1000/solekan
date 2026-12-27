<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegrationEvent;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final readonly class HandleServiceCreatedSeo
{
    public function __construct(
        private SeoGeneratorService $seoGenerator,
        private CreateSeoHandler $createSeoHandler,
        private SeoRepositoryInterface $seoRepository,
    ) {}

    public function handle(ServiceCreatedIntegrationEvent $event): void
    {
        try {
            foreach ($event->translations as $locale => $translation) {
                if (!is_array($translation)) {
                    continue;
                }

                $title = trim((string) ($translation['title'] ?? ''));
                if ($title === '') {
                    Log::warning('[HandleServiceCreatedSeo] Missing title for primary locale', [
                        'serviceId' => $event->serviceId,
                        'locale' => $locale,
                    ]);
                    continue;
                }

                // Idempotency check per locale
                $existing = $this->seoRepository->findBySeoable(
                    $event->serviceId,
                    ServiceModel::class,
                    (string) $locale
                );

                if ($existing !== null) {
                    Log::info('[HandleServiceCreatedSeo] SEO record already exists, skipping', [
                        'serviceId' => $event->serviceId,
                        'locale' => $locale,
                    ]);
                    continue;
                }

                $description = (string) ($translation['short_description'] ?? $translation['description'] ?? '');
                $userMetaTitle = !empty($translation['meta_title']) ? trim((string) $translation['meta_title']) : null;
                $userMetaDesc = !empty($translation['meta_description']) ? trim((string) $translation['meta_description']) : null;
                $userKeywords = $translation['meta_keywords'] ?? $translation['keywords'] ?? [];
                $userRobots = !empty($translation['robots']) ? (string) $translation['robots'] : 'index,follow';
                $slug = !empty($translation['slug']) ? (string) $translation['slug'] : (string) $this->seoGenerator->generateSlug($title, 'service');

                $metaTitle = $userMetaTitle ?: (string) $this->seoGenerator->generateMetaTitle(
                    'service',
                    ['title' => $title]
                );

                $metaDescription = $userMetaDesc ?: (string) $this->seoGenerator->generateMetaDescription(
                    'service',
                    ['description' => $description, 'title' => $title]
                );

                $keywords = is_array($userKeywords)
                    ? $userKeywords
                    : array_filter(array_map('trim', explode(',', (string) $userKeywords)));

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

                $this->createSeoHandler->handle(new CreateSeoCommand($dto));
            }
        } catch (\Throwable $e) {
            Log::error('[HandleServiceCreatedSeo] Failed', [
                'serviceId' => $event->serviceId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
