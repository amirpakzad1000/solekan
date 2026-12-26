<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Contracts;

use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Strategy contract for media type processors.
 * One implementation per media type: image, video, document, null-object.
 */
interface MediaProcessorInterface
{
    /**
     * Whether this processor can handle the given MIME type.
     */
    public function supports(string $mimeType): bool;

    /**
     * Execute processing (thumbnail generation, conversion, metadata extraction, etc.)
     * against an already-stored media record.
     */
    public function process(MediaDTO $dto): ProcessedMedia;
}
