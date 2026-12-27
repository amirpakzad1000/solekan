<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Domain\Entities;

use Studiobarg\Portfolio\Domain\Events\PortfolioCreated;
use Studiobarg\Portfolio\Domain\Events\PortfolioDeleted;
use Studiobarg\Portfolio\Domain\Events\PortfolioRestored;
use Studiobarg\Portfolio\Domain\Events\PortfolioStatusChanged;
use Studiobarg\Portfolio\Domain\Events\PortfolioUpdated;
use Studiobarg\Portfolio\Domain\Exceptions\SectionLimitExceededException;
use Studiobarg\Portfolio\Domain\Exceptions\SectionOwnershipException;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioSlug;
use Studiobarg\Portfolio\Domain\ValueObjects\PortfolioStatus;

class Portfolio
{
    public const MAX_SECTIONS = 50;

    /** @var PortfolioSection[] */
    private array $sections = [];

    /** @var object[] */
    private array $recordedEvents = [];

    /** @var array<string, array> translations keyed by locale */
    private array $translations = [];

    public function __construct(
        private ?string $id,
        private ?PortfolioSlug $slug = null,
        private string $title = '',
        private ?string $description = null,
        private ?string $clientName = null,
        private ?string $projectUrl = null,
        private ?\DateTimeImmutable $startDate = null,
        private ?\DateTimeImmutable $endDate = null,
        private ?PortfolioStatus $status = null,
        private array $serviceIds = [],
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        private ?string $categoryId = null,
    ) {
        $this->status = $status ?? PortfolioStatus::active();
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public static function create(
        PortfolioSlug|string|null $slug,
        string $title,
        ?string $description = null,
        ?string $clientName = null,
        ?string $projectUrl = null,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null,
        ?PortfolioStatus $status = null,
        array $serviceIds = [],
        ?string $categoryId = null,
    ): self {
        $slugVo = is_string($slug)
            ? PortfolioSlug::fromString($slug)
            : $slug;

        $portfolio = new self(
            id: null,
            slug: $slugVo,
            title: $title,
            description: $description,
            clientName: $clientName,
            projectUrl: $projectUrl,
            startDate: $startDate,
            endDate: $endDate,
            status: $status ?? PortfolioStatus::active(),
            serviceIds: $serviceIds,
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable(),
            categoryId: $categoryId,
        );

        $portfolio->recordEvent(new PortfolioCreated($portfolio));

        return $portfolio;
    }

    public function update(
        PortfolioSlug|string|null $slug,
        string $title,
        ?string $description = null,
        ?string $clientName = null,
        ?string $projectUrl = null,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null,
        ?PortfolioStatus $status = null,
        array $serviceIds = [],
        ?string $categoryId = null,
    ): void {
        $this->slug = is_string($slug) ? PortfolioSlug::fromString($slug) : $slug;
        $this->title = $title;
        $this->description = $description;
        $this->clientName = $clientName;
        $this->projectUrl = $projectUrl;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        if ($status !== null) {
            $this->status = $status;
        }
        $this->serviceIds = $serviceIds;
        $this->categoryId = $categoryId;
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new PortfolioUpdated($this));
    }

    public function delete(): void
    {
        $this->recordEvent(new PortfolioDeleted($this));
    }

    public function restore(): void
    {
        $this->recordEvent(new PortfolioRestored($this));
    }

    public function toggleStatus(): void
    {
        $this->status = $this->status->toggle();
        $this->recordEvent(new PortfolioStatusChanged($this));
    }

    // ─────────────────────────────────────────────
    // Section Management
    // ─────────────────────────────────────────────

    public function addSection(PortfolioSection $section): void
    {
        if (count($this->sections) >= self::MAX_SECTIONS) {
            throw new SectionLimitExceededException(self::MAX_SECTIONS);
        }

        $maxOrder = empty($this->sections)
            ? -1
            : max(array_map(fn(PortfolioSection $s) => $s->getOrder(), $this->sections));

        $section->setOrder($maxOrder + 1);
        $this->sections[] = $section;
    }

    public function updateSection(
        string $sectionId,
        ?string $image,
        ?string $videoUrl,
        ?array $metadata,
        int $status,
        array $translations = [],
        ?string $type = null,
    ): void {
        $section = $this->findSectionOrFail($sectionId);
        $section->update($image, $videoUrl, $metadata, $status, $translations, $type);
    }

    public function removeSection(string $sectionId): void
    {
        $this->findSectionOrFail($sectionId);
        $this->sections = array_values(array_filter(
            $this->sections,
            fn(PortfolioSection $s) => $s->getId() !== $sectionId
        ));
    }

    public function reorderSections(array $orderedIds): void
    {
        foreach ($orderedIds as $order => $id) {
            $section = $this->findSectionOrFail($id);
            $section->setOrder($order);
        }
    }

    // ─────────────────────────────────────────────
    // Event Recording
    // ─────────────────────────────────────────────

    public function getRecordedEvents(): array
    {
        return $this->recordedEvents;
    }

    public function clearRecordedEvents(): void
    {
        $this->recordedEvents = [];
    }

    // ─────────────────────────────────────────────
    // Getters
    // ─────────────────────────────────────────────

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getSlug(): ?PortfolioSlug
    {
        return $this->slug;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getClientName(): ?string
    {
        return $this->clientName;
    }

    public function getProjectUrl(): ?string
    {
        return $this->projectUrl;
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function getStatus(): PortfolioStatus
    {
        return $this->status;
    }

    public function getServiceIds(): array
    {
        return $this->serviceIds;
    }

    public function getCategoryId(): ?string
    {
        return $this->categoryId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getSections(): array
    {
        return $this->sections;
    }

    public function setSections(array $sections): void
    {
        $this->sections = $sections;
    }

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

    // ─────────────────────────────────────────────
    // Private Helpers
    // ─────────────────────────────────────────────

    private function findSectionOrFail(string $sectionId): PortfolioSection
    {
        foreach ($this->sections as $section) {
            if ($section->getId() === $sectionId) {
                return $section;
            }
        }

        throw new SectionOwnershipException($sectionId, $this->id ?? '');
    }

    private function recordEvent(object $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
