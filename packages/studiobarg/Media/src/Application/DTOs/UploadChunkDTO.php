<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\DTOs;

use Illuminate\Http\UploadedFile;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;

/**
 * Data Transfer Object representing an individual chunk in a chunked upload sequence.
 */
final class UploadChunkDTO
{
    public function __construct(
        public readonly string        $uploadId,
        public readonly int           $chunkIndex,    // 0-based index
        public readonly int           $totalChunks,
        public readonly UploadedFile  $chunkFile,
        public readonly string        $fileName,
        public readonly int           $totalSize,     // Total expected file size in bytes
        public readonly MediaContext  $context,
        public readonly ?string       $chunkHash = null,
    ) {}

    public function isFirstChunk(): bool
    {
        return $this->chunkIndex === 0;
    }

    public function isFinalChunk(): bool
    {
        return $this->chunkIndex === ($this->totalChunks - 1);
    }
}

