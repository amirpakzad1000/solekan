<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Illuminate\Support\Str;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\AddSectionCommand;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandler;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandlerInterface;
use Studiobarg\Portfolio\Domain\Entities\PortfolioSection;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Studiobarg\Portfolio\Domain\ValueObjects\SectionType;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;

final class AddSectionHandler implements CommandHandlerInterface
{
    private readonly PortfolioSectionFormHandlerInterface $formHandler;

    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly LoggerInterface $logger,
        ?PortfolioSectionFormHandlerInterface $formHandler = null,
    ) {
        $this->formHandler = $formHandler ?? (app()->bound(PortfolioSectionFormHandlerInterface::class)
            ? app(PortfolioSectionFormHandlerInterface::class)
            : new PortfolioSectionFormHandler());
    }

    public function handle(CommandInterface $command): mixed
    {
        /** @var AddSectionCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $sectionId = (string) Str::uuid();

        $section = new PortfolioSection(
            id:          $sectionId,
            portfolioId: $command->portfolioId,
            type:        SectionType::fromString($command->type),
            image:       $command->image,
            videoUrl:    $command->videoUrl,
            metadata:    $command->metadata,
            order:       0,
            status:      $command->status,
        );

        // Attach translations
        foreach ($command->translations as $locale => $data) {
            if (!empty($data['title'])) {
                $section->addTranslation($locale, $data);
            }
        }

        // Add to aggregate (auto-assigns order)
        $portfolio->addSection($section);

        $portfolio = $this->repository->save($portfolio);

        // Sync media on the newly created PortfolioSectionModel if media IDs were passed
        if ($command->imageId || $command->galleryIds || $command->subImage1Id || $command->subImage2Id || $command->subImage3Id || $command->videoThumbnailId) {
            $sectionModel = PortfolioSectionModel::find($sectionId);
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

        $this->logger->info('Section added to portfolio', [
            'portfolioId' => $command->portfolioId,
            'sectionType' => $command->type,
            'sectionId'   => $sectionId,
        ]);

        return $portfolio;
    }
}
