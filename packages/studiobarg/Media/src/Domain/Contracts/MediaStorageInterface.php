<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Contracts;

use Illuminate\Http\UploadedFile;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Primary contract for storing and managing media files.
 * Application code MUST depend on this — never on Spatie or Eloquent directly.
 */
interface MediaStorageInterface
{
    /**
     * Stage an incoming uploaded file onto the temporary disk.
     * Fast I/O operation; no processing.
     *
     * @param UploadedFile $file
     * @return string Relative temporary path
     */
    public function stage(UploadedFile $file): string;

    /**
     * Persist the initial pending Media record in the database.
     *
     * @param UploadedFile $file
     * @param string $tempPath
     * @param MediaContext $context
     * @param string $contentHash
     * @return MediaDTO
     */
    public function storeInitial(
        UploadedFile $file,
        string $tempPath,
        MediaContext $context,
        string $contentHash
    ): MediaDTO;

    /**
     * Finalize media storage in the background: transfers file from temporary
     * disk into the owning model collection, optimizes image / strips EXIF,
     * generates next-gen conversions, and sets status to 'ready'.
     *
     * @param string $mediaId
     * @param string $tempPath
     * @param MediaContext $context
     * @return MediaDTO
     */
    public function finalizeProcessing(
        string $mediaId,
        string $tempPath,
        MediaContext $context
    ): MediaDTO;

    /**
     * Store an uploaded file and return an immutable MediaDTO.
     */
    public function store(UploadedFile $file, MediaContext $context): MediaDTO;

    /**
     * Permanently delete a media item (file + DB record).
     */
    public function delete(string $mediaId): void;

    /**
     * Resolve the URL for a given media ID and optional conversion name.
     * Pass empty string for the original file URL.
     */
    public function getUrl(string $mediaId, string $conversion = ''): string;

    /**
     * Check whether a media record with the given ID exists.
     */
    public function exists(string $mediaId): bool;
}
