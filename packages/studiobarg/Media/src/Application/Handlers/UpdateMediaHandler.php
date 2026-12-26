<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Commands\UpdateMediaCommand;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Exceptions\MediaNotFoundException;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * CQRS Command Handler: persists updated multilingual metadata and attributes.
 * Delegates entirely to MediaRepositoryInterface to maintain strict DDD boundaries.
 */
class UpdateMediaHandler
{
    public function __construct(
        private readonly MediaRepositoryInterface $repository,
    ) {}

    public function handle(UpdateMediaCommand $command): MediaDTO
    {
        $dto = $this->repository->updateMetadata(
            id: $command->mediaId,
            alt: $command->alt,
            description: $command->description,
            name: $command->name
        );

        if ($dto === null) {
            throw new MediaNotFoundException("Media not found: {$command->mediaId}");
        }

        return $dto;
    }
}

