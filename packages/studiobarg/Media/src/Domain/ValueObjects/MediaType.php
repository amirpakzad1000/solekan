<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\ValueObjects;

/**
 * Media Type Value Object
 * 
 * Represents the type of media file (image, video, audio, document)
 */
class MediaType
{
    public const TYPE_IMAGE = 'image';
    public const TYPE_VIDEO = 'video';
    public const TYPE_AUDIO = 'audio';
    public const TYPE_DOCUMENT = 'document';

    private string $value;

    public function __construct(string $value)
    {
        $allowedTypes = [
            self::TYPE_IMAGE,
            self::TYPE_VIDEO,
            self::TYPE_AUDIO,
            self::TYPE_DOCUMENT,
        ];

        if (!in_array($value, $allowedTypes)) {
            throw new \InvalidArgumentException("Invalid media type: {$value}");
        }

        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isImage(): bool
    {
        return $this->value === self::TYPE_IMAGE;
    }

    public function isVideo(): bool
    {
        return $this->value === self::TYPE_VIDEO;
    }

    public function isAudio(): bool
    {
        return $this->value === self::TYPE_AUDIO;
    }

    public function isDocument(): bool
    {
        return $this->value === self::TYPE_DOCUMENT;
    }

    public function equals(MediaType $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Create from MIME type
     */
    public static function fromMimeType(string $mimeType): self
    {
        if (str_starts_with($mimeType, 'image/')) {
            return new self(self::TYPE_IMAGE);
        }

        if (str_starts_with($mimeType, 'video/')) {
            return new self(self::TYPE_VIDEO);
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return new self(self::TYPE_AUDIO);
        }

        return new self(self::TYPE_DOCUMENT);
    }
}

