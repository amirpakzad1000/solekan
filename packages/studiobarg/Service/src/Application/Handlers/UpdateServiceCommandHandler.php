<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Studiobarg\Service\Application\Commands\UpdateService\UpdateServiceCommand;
use Studiobarg\Service\Application\DTO\ServiceDTO;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegrationEvent;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

final class UpdateServiceCommandHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
        private readonly EventBusInterface          $eventBus,
        private readonly LoggerInterface            $logger,
    ) {}

    public function handle(UpdateServiceCommand $command): ServiceDTO
    {
        $serviceId = (string) $command->id;

        // 1. Retrieve existing service
        $existingService = $this->repository->findById($serviceId);
        if ($existingService === null) {
            throw new \InvalidArgumentException("Service not found: {$serviceId}");
        }

        // 2. Capture old translations for event
        $oldTranslations = $this->repository->getTranslations($serviceId);

        // 3. Wrap update logic and translation saving inside DB::transaction
        $service = DB::transaction(function () use ($command, $serviceId) {
            return $this->repository->update($serviceId, [
                'category_id'    => $command->categoryId,
                'author_id'      => $command->authorId,
                'translations'   => $command->translations,
                'plans'          => $command->plans,
                'sections'       => $command->sections,
                'status'         => $command->status ?? 'published',
                'icon'           => $command->icon,
                'featured_image' => $command->featured_image,
                'banner'         => $command->banner,
                'demo_video'     => $command->demo_video,
                'video_url'         => $command->videoUrl,
                'gallery'           => $command->gallery ?? [],
                'gallery_ids'       => $command->gallery_ids,
                'featured_image_id' => $command->featured_image_id,
                'banner_id'         => $command->banner_id,
                'icon_id'           => $command->icon_id,
                'hero_media_ids'    => $command->heroMediaIds,
                'sections_revision' => $command->sectionsRevision,
            ]);
        });

        // 4. Build new translations payload
        $newTranslations = $this->buildTranslationsPayload($command->translations);

        // 5. Dispatch Integration Event IMMEDIATELY AFTER transaction commits
        try {
            $this->eventBus->publish(new ServiceUpdatedIntegrationEvent(
                serviceId:       $serviceId,
                categoryId:      (string) ($command->categoryId ?? ''),
                translations:    $newTranslations,
                oldTranslations: $oldTranslations,
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish ServiceUpdatedIntegrationEvent', [
                'serviceId' => $serviceId,
                'error'     => $e->getMessage(),
            ]);
        }

        return $service;
    }

    private function buildTranslationsPayload(array $translations): array
    {
        $payload = [];
        foreach ($translations as $locale => $translation) {
            if (is_array($translation)) {
                $payload[$locale] = [
                    'title'             => $translation['title'] ?? '',
                    'slug'              => $translation['slug'] ?? null,
                    'short_description' => $translation['short_description'] ?? $translation['shortDescription'] ?? '',
                    'description'       => $translation['description'] ?? '',
                    'meta_title'        => $translation['meta_title'] ?? null,
                    'meta_description'  => $translation['meta_description'] ?? null,
                    'meta_keywords'     => $translation['keywords'] ?? $translation['meta_keywords'] ?? null,
                    'robots'            => $translation['robots'] ?? null,
                ];
            }
        }
        return $payload;
    }
}
