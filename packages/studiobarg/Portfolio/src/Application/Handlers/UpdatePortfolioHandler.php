<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\UpdatePortfolioCommand;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioMediaUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioSlug;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioStatus;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

final class UpdatePortfolioHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var UpdatePortfolioCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        // Capture old translations for comparison in integration event
        $oldTranslationsPayload = $this->buildOldTranslationsPayload($portfolio);

        // Parse dates
        $startDate = $command->startDate
            ? new \DateTimeImmutable($command->startDate)
            : null;
        $endDate = $command->endDate
            ? new \DateTimeImmutable($command->endDate)
            : null;

        // Wrap in transaction: apply updates, persist, and handle media
        $updatedPortfolio = DB::transaction(function () use ($command, $portfolio, $startDate, $endDate) {
            // Apply domain updates on the aggregate
            $portfolio->update(
                slug: !empty($command->slug) ? PortfolioSlug::fromString($command->slug) : null,
                title: $command->title,
                description: $command->description,
                clientName: $command->clientName,
                projectUrl: $command->projectUrl,
                startDate: $startDate,
                endDate: $endDate,
                status: PortfolioStatus::fromString($command->status),
                serviceIds: $command->serviceIds,
                categoryId: $command->categoryId,
            );

            // Attach translations to entity before persisting
            foreach ($command->translations as $locale => $transData) {
                $portfolio->addTranslation($locale, $transData);
            }

            // Persist via repository
            $saved = $this->repository->save($portfolio);

            // Handle media changes
            $this->handleMediaChanges($command);

            return $saved;
        });

        // Dispatch domain events
        foreach ($portfolio->getRecordedEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
        $portfolio->clearRecordedEvents();

        // Dispatch Integration Events IMMEDIATELY AFTER transaction commits
        $translationsPayload = $this->buildTranslationsPayload($command->translations);

        try {
            $this->eventBus->publish(
                new PortfolioUpdatedIntegration(
                    portfolioId:     $command->portfolioId,
                    translations:    $translationsPayload,
                    oldTranslations: $oldTranslationsPayload,
                    status:          $command->status,
                )
            );

            $this->eventBus->publish(
                new PortfolioUpdatedIntegrationEvent(
                    portfolioId:     $command->portfolioId,
                    slug:            $command->slug ?? '',
                    status:          $command->status,
                    translations:    $translationsPayload,
                    oldTranslations: $oldTranslationsPayload,
                )
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioUpdatedIntegration', [
                'portfolioId' => $command->portfolioId,
                'error'       => $e->getMessage(),
            ]);
        }

        return $updatedPortfolio;
    }

    private function buildOldTranslationsPayload(\Studiobarg\Portfolio\Domain\Entities\Portfolio $portfolio): array
    {
        $payload = [];
        foreach ($portfolio->getTranslations() as $locale => $data) {
            $payload[$locale] = ['title' => $data['title'] ?? ''];
        }
        return $payload;
    }

    private function buildTranslationsPayload(array $translations): array
    {
        $payload = [];
        foreach ($translations as $locale => $data) {
            if (!empty($data['title'])) {
                $payload[$locale] = [
                    'title'            => $data['title'] ?? '',
                    'description'      => $data['description'] ?? '',
                    'meta_title'       => $data['meta_title'] ?? '',
                    'meta_description' => $data['meta_description'] ?? '',
                ];
            }
        }
        return $payload;
    }

    private function handleMediaChanges(UpdatePortfolioCommand $command): void
    {
        $model = PortfolioModel::find($command->portfolioId);

        if ($model === null) {
            return;
        }

        $mediaChanged = false;
        $changedCollections = [];

        // Handle featured_image_large
        if ($command->featuredImageLarge !== null) {
            optional($model->getFirstMedia('featured_image_large'))?->delete();
            $model->addMedia($command->featuredImageLarge)->toMediaCollection('featured_image_large');
            $mediaChanged = true;
            $changedCollections[] = 'featured_image_large';
        }

        // Handle featured_image_small
        if ($command->featuredImageSmall !== null) {
            optional($model->getFirstMedia('featured_image_small'))?->delete();
            $model->addMedia($command->featuredImageSmall)->toMediaCollection('featured_image_small');
            $mediaChanged = true;
            $changedCollections[] = 'featured_image_small';
        }

        // Handle gallery
        if (!empty($command->gallery)) {
            foreach ($command->gallery as $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    $model->addMedia($file)->toMediaCollection('gallery');
                }
            }
            $mediaChanged = true;
            $changedCollections[] = 'gallery';
        }

        // Handle documents
        if (!empty($command->documents)) {
            foreach ($command->documents as $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    $model->addMedia($file)->toMediaCollection('documents');
                }
            }
            $mediaChanged = true;
            $changedCollections[] = 'documents';
        }

        // Publish PortfolioMediaUpdatedIntegrationEvent if media changed
        if ($mediaChanged) {
            foreach ($changedCollections as $collection) {
                try {
                    $this->eventBus->publish(
                        new PortfolioMediaUpdatedIntegrationEvent(
                            portfolioId: $command->portfolioId,
                            collectionName: $collection,
                        )
                    );
                } catch (\Throwable $e) {
                    $this->logger->error('Failed to publish PortfolioMediaUpdatedIntegrationEvent', [
                        'portfolioId' => $command->portfolioId,
                        'collectionName' => $collection,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
