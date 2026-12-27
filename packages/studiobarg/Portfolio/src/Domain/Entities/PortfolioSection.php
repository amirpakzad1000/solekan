<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Domain\Entities;

use Studiobarg\Portfolio\Domain\ValueObjects\SectionType;

class PortfolioSection
{
    /** @var array<string, array> translations keyed by locale */
    private array $translations = [];

    public function __construct(
        private ?string $id,
        private string $portfolioId,
        private SectionType $type,
        private ?string $image,
        private ?string $videoUrl,
        private ?array $metadata,
        private int $order,
        private int $status,
    ) {}

    public function update(
        ?string $image,
        ?string $videoUrl,
        ?array $metadata,
        int $status,
        array $translations = [],
        ?string $type = null,
    ): void {
        if ($type !== null) {
            $this->type = SectionType::fromString($type);
        }
        $this->image       = $image;
        $this->videoUrl    = $videoUrl;
        $this->metadata    = $metadata;
        $this->status      = $status;

        foreach ($translations as $locale => $data) {
            $this->translations[$locale] = $data;
        }
    }

    // ─── Translation helpers ─────────────────────────────────────────────────

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function setTranslations(array $translations): void
    {
        $this->translations = $translations;
    }

    public function addTranslation(string $locale, array $data): void
    {
        $this->translations[$locale] = $data;
    }

    /** Convenience: get title for current/given locale */
    public function getTitle(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        return $this->translations[$locale]['title']
               ?? (reset($this->translations)['title'] ?? '');
    }

    // ─── Getters ─────────────────────────────────────────────────────────────

    public function getId(): ?string   { return $this->id; }
    public function getPortfolioId(): string { return $this->portfolioId; }
    public function getOrder(): int    { return $this->order; }
    public function getType(): SectionType { return $this->type; }
    public function getImage(): ?string    { return $this->image; }
    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function getMetadata(): ?array  { return $this->metadata; }
    public function getStatus(): int       { return $this->status; }
    public function isPublished(): bool    { return $this->status === 1; }

    public function setOrder(int $order): void { $this->order = $order; }

    public function belongsTo(string $portfolioId): bool
    {
        return $this->portfolioId === $portfolioId;
    }
}
