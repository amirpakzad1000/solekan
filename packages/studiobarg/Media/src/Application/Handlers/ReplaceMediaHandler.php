<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Commands\ReplaceMediaCommand;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * CQRS Command Handler: atomically replaces one media with another.
 * 1. Delete old file via storage interface.
 * 2. Store new file via storage interface.
 * Both operations fire their respective domain events.
 */
class ReplaceMediaHandler
{
    public function __construct(
        private readonly MediaStorageInterface $storage,
    ) {}

    public function handle(ReplaceMediaCommand $command): MediaDTO
    {
        // Delete the old record (fires MediaDeleted event).
        $this->storage->delete($command->oldMediaId);

        // Upload the new file (fires MediaUploaded + dispatches ProcessMediaJob).
        return $this->storage->store($command->newFile, $command->context);
    }
}
