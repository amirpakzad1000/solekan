<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Facades\DB;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\CreatePortfolioCommand;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioMediaUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Domain\Entities\Portfolio;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioSlug;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioStatus;

final class CreatePortfolioHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var CreatePortfolioCommand $command */

        // 1. Create, persist and handle media within a single transaction
        $portfolio = DB::transaction(function () use ($command): Portfolio {
            $portfolio = Portfolio::create(
                slug: !empty($command->slug) ? PortfolioSlug::fromString($command->slug) : null,
                title: $command->title,
                description: $command->description,
                clientName: $command->clientName,
                projectUrl: $command->projectUrl,
                startDate: $command->startDate ? new \DateTimeImmutable($command->startDate) : null,
                endDate: $command->endDate ? new \DateTimeImmutable($command->endDate) : null,
                status: PortfolioStatus::fromString($command->status),
                serviceIds: $command->serviceIds,
                categoryId: $command->categoryId,
            );

            // Attach translations to entity before persisting
            foreach ($command->translations as $locale => $transData) {
                $portfolio->addTranslation($locale, $transData);
            }

            $savedPortfolio = $this->repository->save($portfolio);

            // Handle media uploads on the persisted model
            $this->handleMediaUploads($savedPortfolio, $command);

            return $savedPortfolio;
        });

        // 2. Dispatch domain events
        foreach ($portfolio->getRecordedEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
        $portfolio->clearRecordedEvents();

        // 3. Dispatch Integration Events IMMEDIATELY AFTER transaction commits
        $translationsPayload = $this->buildTranslationsPayload($command->translations);

        try {
            $this->eventBus->publish(new PortfolioCreatedIntegration(
                portfolioId:  $portfolio->getId(),
                translations: $translationsPayload,
                status:       $portfolio->getStatus()->getValue(),
            ));

            $this->eventBus->publish(new PortfolioCreatedIntegrationEvent(
                portfolioId:  $portfolio->getId(),
                slug:         $portfolio->getSlug()?->getValue() ?? '',
                status:       $portfolio->getStatus()->getValue(),
                translations: $translationsPayload,
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioCreatedIntegration', [
                'portfolioId' => $portfolio->getId(),
                'error'       => $e->getMessage(),
            ]);
        }

        return $portfolio;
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

    private function handleMediaUploads(Portfolio $portfolio, CreatePortfolioCommand $command): void
    {
        $portfolioId = $portfolio->getId();
        $model = \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::find($portfolioId);

        if ($model === null) {
            return;
        }

        $hasMedia = false;

        if ($command->featuredImageLarge !== null) {
            $model->addMedia($command->featuredImageLarge)->toMediaCollection('featured_image_large');
            $hasMedia = true;
        }

        if ($command->featuredImageSmall !== null) {
            $model->addMedia($command->featuredImageSmall)->toMediaCollection('featured_image_small');
            $hasMedia = true;
        }

        if (!empty($command->gallery)) {
            foreach ($command->gallery as $image) {
                if ($image instanceof \Illuminate\Http\UploadedFile) {
                    $model->addMedia($image)->toMediaCollection('gallery');
                }
            }
            $hasMedia = true;
        }

        if (!empty($command->documents)) {
            foreach ($command->documents as $document) {
                if ($document instanceof \Illuminate\Http\UploadedFile) {
                    $model->addMedia($document)->toMediaCollection('documents');
                }
            }
            $hasMedia = true;
        }

        if ($hasMedia) {
            try {
                $this->eventBus->publish(new PortfolioMediaUpdatedIntegrationEvent(
                    portfolioId: $portfolioId,
                    collectionName: 'all',
                ));
            } catch (\Throwable $e) {
                $this->logger->error('Failed to publish PortfolioMediaUpdatedIntegrationEvent', [
                    'portfolioId' => $portfolioId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
