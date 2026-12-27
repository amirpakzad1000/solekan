<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Commands\DeleteSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\DeleteSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final readonly class HandleServiceDeletedSeo
{
    public function __construct(
        private SeoRepositoryInterface $seoRepository,
        private DeleteSeoHandler $deleteSeoHandler,
        private UpdateSeoHandler $updateSeoHandler,
    ) {}

    public function handle(ServiceDeletedIntegrationEvent $event): void
    {
        try {
            $seoMeta = $this->seoRepository->findBySeoable(
                $event->serviceId,
                ServiceModel::class
            );

            if ($seoMeta === null) {
                Log::info('[HandleServiceDeletedSeo] No SEO record found for service, skipping', [
                    'serviceId' => $event->serviceId,
                ]);
                return;
            }

            if ($event->forceDelete) {
                $this->deleteSeoHandler->handle(new DeleteSeoCommand($seoMeta->id()));
            } else {
                $dto = new UpdateSeoDto(isActive: false);
                $this->updateSeoHandler->handle(new UpdateSeoCommand($seoMeta->id(), $dto));
            }
        } catch (\Throwable $e) {
            Log::error('[HandleServiceDeletedSeo] Failed', [
                'serviceId' => $event->serviceId,
                'forceDelete' => $event->forceDelete,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
