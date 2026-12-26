<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\ValueObjects;

/**
 * Media Size Value Object
 * 
 * Represents file size in bytes with validation
 */
class MediaSize
{
    private int $bytes;

    public function __construct(int $bytes)
    {
        if ($bytes < 0) {
            throw new \InvalidArgumentException("File size cannot be negative");
        }

        $this->bytes = $bytes;
    }

    public function getBytes(): int
    {
        return $this->bytes;
    }

    public function getKilobytes(): float
    {
        return round($this->bytes / 1024, 2);
    }

    public function getMegabytes(): float
    {
        return round($this->bytes / (1024 * 1024), 2);
    }

    public function exceeds(int $maxBytes): bool
    {
        return $this->bytes > $maxBytes;
    }

    public function equals(MediaSize $other): bool
    {
        return $this->bytes === $other->bytes;
    }

    public function __toString(): string
    {
        if ($this->bytes < 1024) {
            return $this->bytes . ' B';
        }

        if ($this->bytes < 1024 * 1024) {
            return $this->getKilobytes() . ' KB';
        }

        return $this->getMegabytes() . ' MB';
    }

    /**
     * Create from bytes
     */
    public static function fromBytes(int $bytes): self
    {
        return new self($bytes);
    }

    /**
     * Create from megabytes
     */
    public static function fromMegabytes(float $mb): self
    {
        return new self((int)($mb * 1024 * 1024));
    }
}

