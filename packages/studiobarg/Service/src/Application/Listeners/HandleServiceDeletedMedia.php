<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Media\Application\Services\MediaCollectionCleanupInterface;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final class HandleServiceDeletedMedia
{
    private const MEDIA_COLLECTIONS = [
        'featured_image',
        'icon',
        'banner',
        'gallery',
        'documents',
    ];

    public function __construct(
        private readonly ?MediaCollectionCleanupInterface $cleanupService = null,
    ) {}

    public function handle(ServiceDeletedIntegrationEvent $event): void
    {
        // Only process force deletes
        if (!$event->forceDelete) {
            return;
        }

        try {
            // Find the service (withTrashed since it's been deleted)
            $service = ServiceModel::withTrashed()->find($event->serviceId);

            if ($service === null) {
                Log::info('[HandleServiceDeletedMedia] Service not found, skipping media cleanup', [
                    'serviceId' => $event->serviceId,
                ]);

                return;
            }

            // Check if service has any media at all
            $totalMedia = $service->media()->count();
            if ($totalMedia === 0) {
                Log::info('[HandleServiceDeletedMedia] No media found for service', [
                    'serviceId' => $event->serviceId,
                ]);

                return;
            }

            if ($this->cleanupService !== null) {
                $this->cleanupService->clearCollections($service, self::MEDIA_COLLECTIONS);
            } else {
                // Fallback: delete media per collection with error isolation
                foreach (self::MEDIA_COLLECTIONS as $collection) {
                    try {
                        $service->clearMediaCollection($collection);
                    } catch (\Throwable $e) {
                        Log::error('[HandleServiceDeletedMedia] Failed to clear collection', [
                            'serviceId'  => $event->serviceId,
                            'collection' => $collection,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                }
            }

            Log::info('[HandleServiceDeletedMedia] Media cleanup completed', [
                'serviceId'    => $event->serviceId,
                'totalCleared' => $totalMedia,
            ]);
        } catch (\Throwable $e) {
            Log::error('[HandleServiceDeletedMedia] Failed', [
                'serviceId' => $event->serviceId,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
