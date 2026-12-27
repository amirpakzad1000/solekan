<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Policies\ServiceSeoPolicy;
use Studiobarg\Seo\Infrastructure\Jobs\RegenerateSitemapJob;
use Studiobarg\Service\Domain\Events\ServiceUpdated;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

/**
 * Syncs SEO meta (robots, is_active) when service status/availability changes,
 * and triggers sitemap regeneration.
 */
final class ServiceSeoSyncListener
{
    private const SERVICE_ELOQUENT_CLASS = ServiceModel::class;

    public function __construct(
        private readonly ServiceSeoDataProviderInterface $serviceDataProvider,
        private readonly ServiceSeoPolicy $servicePolicy,
        private readonly SeoRepositoryInterface $repository,
        private readonly UpdateSeoHandler $updateHandler
    ) {
    }

    public function handleServiceUpdated(ServiceUpdated $event): void
    {
        if (!class_exists(self::SERVICE_ELOQUENT_CLASS)) {
            return;
        }

        $serviceId = $event->serviceId;

        $signals = $this->serviceDataProvider->getServiceSeoSignals($serviceId);
        if ($signals === null) {
            return;
        }

        $seoMeta = $this->repository->findBySeoable($serviceId, self::SERVICE_ELOQUENT_CLASS);
        if ($seoMeta === null) {
            $this->scheduleSitemapRegeneration();
            return;
        }

        $targetRobots = $this->servicePolicy->resolveRobots($signals);
        $targetIncludeInSitemap = $this->servicePolicy->shouldIncludeInSitemap($signals);
        $currentRobots = $seoMeta->robots();
        $currentActive = $seoMeta->isActive();

        $needsRobots = $currentRobots !== $targetRobots;
        $needsActive = $targetIncludeInSitemap !== $currentActive;

        if (!$needsRobots && !$needsActive) {
            $this->scheduleSitemapRegeneration();
            return;
        }

        $dto = new UpdateSeoDto(
            robots: $needsRobots ? $targetRobots : null,
            isActive: $needsActive ? $targetIncludeInSitemap : null
        );

        try {
            $this->updateHandler->handle(new UpdateSeoCommand($seoMeta->id(), $dto));
        } catch (\Throwable $e) {
            Log::warning('ServiceSeoSyncListener: failed to update seo_meta', [
                'service_id' => $serviceId,
                'message' => $e->getMessage(),
            ]);
        }

        $this->scheduleSitemapRegeneration();
    }

    private function scheduleSitemapRegeneration(): void
    {
        if (!class_exists(RegenerateSitemapJob::class)) {
            return;
        }
        RegenerateSitemapJob::dispatchIfEnabled();
    }
}
