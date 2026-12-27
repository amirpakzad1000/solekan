<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

/**
 * DTO for processed form data after validation and serialization
 */
readonly class ProcessedFormDataDTO
{
    public function __construct(
        public string $type,
        public int $status,
        public ?string $image,
        public ?string $videoUrl,
        public array $metadata,
        public array $translations,
        public bool $isValid,
        public array $errors = []
    ) {}

    /**
     * Create a successful processing result
     */
    public static function success(
        string $type,
        int $status,
        ?string $image,
        ?string $videoUrl,
        array $metadata,
        array $translations
    ): self {
        return new self(
            type: $type,
            status: $status,
            image: $image,
            videoUrl: $videoUrl,
            metadata: $metadata,
            translations: $translations,
            isValid: true,
            errors: []
        );
    }

    /**
     * Create a failed processing result
     */
    public static function failure(array $errors): self
    {
        return new self(
            type: '',
            status: 0,
            image: null,
            videoUrl: null,
            metadata: [],
            translations: [],
            isValid: false,
            errors: $errors
        );
    }

    /**
     * Get data suitable for command creation
     */
    public function toCommandData(): array
    {
        return [
            'type' => $this->type,
            'status' => $this->status,
            'image' => $this->image,
            'video_url' => $this->videoUrl,
            'metadata' => $this->metadata,
            'translations' => $this->translations,
        ];
    }
}