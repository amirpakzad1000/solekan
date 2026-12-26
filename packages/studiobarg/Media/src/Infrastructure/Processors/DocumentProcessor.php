<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Processors;

use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Stub for document MIME types (PDF, Office, text).
 * Plug in PDF thumbnail extraction / metadata reader here when ready.
 */
final class DocumentProcessor implements MediaProcessorInterface
{
    private const SUPPORTED_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    public function supports(string $mimeType): bool
    {
        return in_array($mimeType, self::SUPPORTED_TYPES, true);
    }

    public function process(MediaDTO $dto): ProcessedMedia
    {
        // TODO: extract first page thumbnail for PDF, read metadata, etc.
        // $thumbnailPath = $this->pdfRenderer->thumbnail($dto->id);

        return ProcessedMedia::noOp($dto->id);
    }
}
