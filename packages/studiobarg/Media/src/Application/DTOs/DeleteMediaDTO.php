<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\DTOs;

/**
 * Delete Media DTO
 * 
 * Data Transfer Object for media deletion operations
 */
class DeleteMediaDTO
{
    public function __construct(
        public readonly string $mediaId,
        public readonly bool $deleteFile = true,
        public readonly bool $deleteConversions = true,
    ) {
    }

    /**
     * Create from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            mediaId: $data['media_id'] ?? $data['mediaId'] ?? $data['id'],
            deleteFile: $data['delete_file'] ?? $data['deleteFile'] ?? true,
            deleteConversions: $data['delete_conversions'] ?? $data['deleteConversions'] ?? true,
        );
    }

    /**
     * Create from ID
     */
    public static function fromId(string $id, bool $deleteFile = true, bool $deleteConversions = true): self
    {
        return new self(
            mediaId: $id,
            deleteFile: $deleteFile,
            deleteConversions: $deleteConversions,
        );
    }
}

