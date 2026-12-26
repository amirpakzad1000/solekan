<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\DTOs;

use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Result DTO representing the state of a chunked upload operation.
 */
final class ChunkedUploadResult
{
    public function __construct(
        public readonly bool      $isCompleted,
        public readonly string    $uploadId,
        public readonly int       $chunkIndex,
        public readonly int       $totalChunks,
        public readonly int       $bytesReceived,
        public readonly ?MediaDTO $media = null,
        public readonly string    $message = '',
    ) {}

    public static function inProgress(
        string $uploadId,
        int $chunkIndex,
        int $totalChunks,
        int $bytesReceived
    ): self {
        return new self(
            isCompleted: false,
            uploadId: $uploadId,
            chunkIndex: $chunkIndex,
            totalChunks: $totalChunks,
            bytesReceived: $bytesReceived,
            media: null,
            message: "Chunk {$chunkIndex} of {$totalChunks} received successfully."
        );
    }

    public static function completed(
        string $uploadId,
        int $totalChunks,
        int $totalBytes,
        MediaDTO $media
    ): self {
        return new self(
            isCompleted: true,
            uploadId: $uploadId,
            chunkIndex: $totalChunks - 1,
            totalChunks: $totalChunks,
            bytesReceived: $totalBytes,
            media: $media,
            message: 'All chunks received, file assembled, validated, and media record created.'
        );
    }

    public function toArray(): array
    {
        return [
            'is_completed'   => $this->isCompleted,
            'upload_id'      => $this->uploadId,
            'chunk_index'    => $this->chunkIndex,
            'total_chunks'   => $this->totalChunks,
            'bytes_received' => $this->bytesReceived,
            'media'          => $this->media?->toArray(),
            'message'        => $this->message,
        ];
    }
}

