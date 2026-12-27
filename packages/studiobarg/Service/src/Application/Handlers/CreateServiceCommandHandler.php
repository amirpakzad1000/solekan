<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Studiobarg\Service\Application\Commands\CreateService\CreateServiceCommand;
use Studiobarg\Service\Application\DTO\ServiceDTO;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegrationEvent;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

final class CreateServiceCommandHandler
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
        private readonly EventBusInterface          $eventBus,
        private readonly LoggerInterface            $logger,
    ) {}

    public function handle(CreateServiceCommand $command): ServiceDTO
    {
        // 1. Generate UUID v4
        $serviceId = Str::uuid()->toString();

        // 2. Wrap creation logic and translation saving inside DB::transaction
        $service = DB::transaction(function () use ($command, $serviceId) {
            $data = [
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
                'gallery'           => $command->gallery,
                'gallery_ids'       => $command->gallery_ids,
                'featured_image_id' => $command->featured_image_id,
                'banner_id'         => $command->banner_id,
                'icon_id'           => $command->icon_id,
                'hero_media_ids'    => $command->heroMediaIds,
            ];

            return $this->repository->create($serviceId, $data);
        });

        // 3. Build translations payload for event
        $translations = $this->buildTranslationsPayload($command->translations);

        // 4. Dispatch Integration Event IMMEDIATELY AFTER transaction commits
        try {
            $this->eventBus->publish(new ServiceCreatedIntegrationEvent(
                serviceId:    $serviceId,
                categoryId:   (string) ($command->categoryId ?? ''),
                translations: $translations,
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish ServiceCreatedIntegrationEvent', [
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
                    'short_description' => $translation['short_description'] ?? '',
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
