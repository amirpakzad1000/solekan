<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * CQRS Command Handler: orchestrates high-performance asynchronous media upload.
 *
 * Responsibilities (SRP):
 *   1. Validate file via MediaValidator (deep binary inspection, MIME sniffing, anti-malware).
 *   2. Deduplication check via SHA-256 content hash.
 *   3. Stage raw file into temporary storage (fast non-blocking I/O).
 *   4. Persist initial metadata with status 'pending' in the database.
 *   5. Dispatch domain event MediaUploadRequested to trigger background processing.
 *   6. Immediately return initial MediaDTO to caller.
 *
 * ZERO heavy processing, EXIF stripping, or format conversions occur synchronously.
 */
class UploadMediaHandler
{
    public function __construct(
        private readonly MediaStorageInterface    $storage,
        private readonly MediaRepositoryInterface $repository,
        private readonly MediaValidator            $validator,
    ) {}

    public function handle(UploadMediaCommand $command): MediaDTO
    {
        // 1. Deep security validation (magic bytes, MIME sniffing, web shell prevention)
        $this->validator->validate($command->file);

        // 2. Deduplication: if identical file content already exists, reuse it intact.
        $realPath = $command->file->getRealPath();
        $filePath = ($realPath !== false && $realPath !== '') ? $realPath : $command->file->getPathname();
        $hash = hash_file('sha256', $filePath);
        $existing = $this->repository->findByContentHash($hash);

        if ($existing !== null && !$existing->isFailed()) {
            return $existing->withDuplicateReused(true);
        }

        // 3. Stage the file into temporary storage (fast, non-blocking)
        $tempPath = $this->storage->stage($command->file);

        // 4. Save initial metadata to database with status 'pending'
        $dto = $this->storage->storeInitial(
            file: $command->file,
            tempPath: $tempPath,
            context: $command->context,
            contentHash: $hash,
        );

        // 5. Dispatch Domain Event to trigger async background processing (EDA)
        event(new MediaUploadRequested($dto, $tempPath, $command->context));

        // 6. Immediately return the pending MediaDTO
        return $dto;
    }
}
