<?php

namespace Studiobarg\Article\Domain\ValueObjects;

class ArticleStatus
{
    public const DRAFT     = 'draft';
    public const PENDING   = 'pending';    // در انتظار تأیید
    public const SCHEDULED = 'scheduled';  // زمان‌بندی شده (scheduled_at پر است)
    public const PUBLISHED = 'published';
    public const ARCHIVED  = 'archived';
    public const REJECTED  = 'rejected';

    private static array $valid = [
        self::DRAFT,
        self::PENDING,
        self::SCHEDULED,
        self::PUBLISHED,
        self::ARCHIVED,
        self::REJECTED,
    ];

    private function __construct(
        public string $value
    ) {
        if (!in_array($value, self::$valid, true)) {
            throw new \InvalidArgumentException("Invalid article status: {$value}");
        }
    }

    public static function draft(): self     { return new self(self::DRAFT); }
    public static function pending(): self   { return new self(self::PENDING); }
    public static function scheduled(): self { return new self(self::SCHEDULED); }
    public static function published(): self { return new self(self::PUBLISHED); }
    public static function archived(): self  { return new self(self::ARCHIVED); }
    public static function rejected(): self  { return new self(self::REJECTED); }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string { return $this->value; }

    public function isDraft(): bool     { return $this->value === self::DRAFT; }
    public function isPending(): bool   { return $this->value === self::PENDING; }
    public function isScheduled(): bool { return $this->value === self::SCHEDULED; }
    public function isPublished(): bool { return $this->value === self::PUBLISHED; }
    public function isArchived(): bool  { return $this->value === self::ARCHIVED; }
    public function isRejected(): bool  { return $this->value === self::REJECTED; }

    public function canTransitionTo(self $next): bool
    {
        return match($this->value) {
            self::DRAFT     => in_array($next->value, [self::PENDING, self::SCHEDULED, self::PUBLISHED]),
            self::PENDING   => in_array($next->value, [self::PUBLISHED, self::SCHEDULED, self::REJECTED, self::DRAFT]),
            self::SCHEDULED => in_array($next->value, [self::PUBLISHED, self::PENDING, self::DRAFT]),
            self::PUBLISHED => in_array($next->value, [self::ARCHIVED, self::DRAFT]),
            self::REJECTED  => in_array($next->value, [self::DRAFT]),
            self::ARCHIVED  => in_array($next->value, [self::DRAFT]),
            default         => false,
        };
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
