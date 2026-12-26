<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Commands\DeleteMediaCommand;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Exceptions\MediaNotFoundException;

/**
 * CQRS Command Handler: deletes one media item.
 * Delegates entirely to MediaStorageInterface — no Spatie, no Eloquent.
 */
class DeleteMediaHandler
{
    public function __construct(
        private readonly MediaStorageInterface $storage,
    ) {}

    public function handle(DeleteMediaCommand $command): void
    {
        if (!$this->storage->exists($command->mediaId)) {
            throw new MediaNotFoundException("Media not found: {$command->mediaId}");
        }

        $this->storage->delete($command->mediaId);
    }
}
