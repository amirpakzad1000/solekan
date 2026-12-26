<?php
// Studiobarg/Slug/Domain/Entities/SlugHistory.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Entities;

final class SlugHistory
{
    private function __construct(
        private readonly ?string   $id,
        private readonly string    $slugId,
        private readonly string $oldSlug,
        private readonly string $newSlug,
        private readonly string $locale,
        private readonly \DateTimeImmutable $changedAt,
    ) {}

    public static function record(
        string    $slugId,
        string $oldSlug,
        string $newSlug,
        string $locale,
    ): self {
        return new self(
            id:        null,
            slugId:    $slugId,
            oldSlug:   $oldSlug,
            newSlug:   $newSlug,
            locale:    $locale,
            changedAt: new \DateTimeImmutable(),
        );
    }

    public function getId(): ?string                    { return $this->id; }
    public function getSlugId(): string                 { return $this->slugId; }
    public function getOldSlug(): string             { return $this->oldSlug; }
    public function getNewSlug(): string             { return $this->newSlug; }
    public function getLocale(): string              { return $this->locale; }
    public function getChangedAt(): \DateTimeImmutable { return $this->changedAt; }
}
