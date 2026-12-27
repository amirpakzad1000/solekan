<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\UpdateSectionCommand;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandler;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandlerInterface;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;

final class UpdateSectionHandler implements CommandHandlerInterface
{
    private readonly PortfolioSectionFormHandlerInterface $formHandler;

    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        ?PortfolioSectionFormHandlerInterface $formHandler = null,
    ) {
        $this->formHandler = $formHandler ?? (app()->bound(PortfolioSectionFormHandlerInterface::class)
            ? app(PortfolioSectionFormHandlerInterface::class)
            : new PortfolioSectionFormHandler());
    }

    public function handle(CommandInterface $command): mixed
    {
        /** @var UpdateSectionCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $portfolio->updateSection(
            sectionId:    $command->sectionId,
            image:        $command->image,
            videoUrl:     $command->videoUrl,
            metadata:     $command->metadata,
            status:       $command->status,
            translations: $command->translations,
            type:         $command->type,
        );

        $portfolio = $this->repository->save($portfolio);

        // Sync media on the updated PortfolioSectionModel if media IDs were passed
        if ($command->imageId || $command->galleryIds || $command->subImage1Id || $command->subImage2Id || $command->subImage3Id || $command->videoThumbnailId) {
            $sectionModel = PortfolioSectionModel::find($command->sectionId);
            if ($sectionModel) {
                $this->formHandler->syncSectionMedia($sectionModel, [
                    'type'               => $command->type,
                    'image_id'           => $command->imageId,
                    'image'              => $command->image,
                    'gallery_ids'        => $command->galleryIds,
                    'sub_image_1_id'     => $command->subImage1Id,
                    'sub_image_2_id'     => $command->subImage2Id,
                    'sub_image_3_id'     => $command->subImage3Id,
                    'video_thumbnail_id' => $command->videoThumbnailId,
                ]);
            }
        }

        return $portfolio;
    }
}
