<?php

namespace Studiobarg\Article\Domain\Entities;

use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;

class Article
{
    /** @var ArticleTranslation[] */
    private array $translations = [];

    public function __construct(
        public ?string                      $id,
        public ArticleStatus                $status,
        public ?string                      $authorId,
        public ?string                      $categoryId,
         public ?array                      $categories,
        private array                       $tags,
        private int                         $readingTime,
        private int                         $views,
        private  bool               $isFeatured,
        private  int                $priority,
        private  ?string            $internalNote,
        private  ?string            $updatedBy,
        private ?string                     $approvedBy,
        private ?\DateTimeImmutable         $approvedAt,
        public ?\DateTimeImmutable          $publishedAt,
        public ?\DateTimeImmutable          $scheduledAt,
        private  \DateTimeImmutable $createdAt,
        private  \DateTimeImmutable $updatedAt,
    ) {}

    // --- Translations ---

    public function addTranslation(ArticleTranslation $translation): void
    {
        $this->translations[(string) $translation->locale] = $translation;
    }

    // --- Status Transitions ---

    public function publish(): void
    {
        $next = ArticleStatus::published();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot transition from [{$this->status}] to [published]."
            );
        }

        $this->status      = $next;
        $this->publishedAt = new \DateTimeImmutable();
    }

    public function unpublish(): void
    {
        $next = ArticleStatus::draft();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot transition from [{$this->status}] to [draft]."
            );
        }

        $this->status = $next;
    }

    public function approve(string $approvedBy): void
    {
        $next = ArticleStatus::published();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot approve article in [{$this->status}] status."
            );
        }

        $this->approvedBy  = $approvedBy;
        $this->approvedAt  = new \DateTimeImmutable();
        $this->status      = $next;
        $this->publishedAt = new \DateTimeImmutable();
    }

    public function schedule(\DateTimeImmutable $scheduledAt): void
    {
        $next = ArticleStatus::scheduled();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot schedule article in [{$this->status}] status."
            );
        }

        $this->scheduledAt = $scheduledAt;
        $this->status      = $next;
    }

    public function submitForReview(): void
    {
        $next = ArticleStatus::pending();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot submit article in [{$this->status}] status for review."
            );
        }

        $this->status = $next;
    }

    public function reject(): void
    {
        $next = ArticleStatus::rejected();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot reject article in [{$this->status}] status."
            );
        }

        $this->status = $next;
    }

    public function archive(): void
    {
        $next = ArticleStatus::archived();

        if (!$this->status->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot archive article in [{$this->status}] status."
            );
        }

        $this->status = $next;
    }

    // --- Business Logic ---

    public function incrementViews(): void
    {
        $this->views++;
    }

    public function isPublished(): bool
    {
        return $this->status->isPublished()
            && $this->publishedAt !== null
            && $this->publishedAt <= new \DateTimeImmutable();
    }

    public function updateReadingTime(int $readingTime): void
    {
        $this->readingTime = $readingTime;
    }

    public function getTranslation(string $locale): ?ArticleTranslation
    {
        return $this->translations[$locale] ?? null;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function setTags(array $tags): void
    {
        $this->tags = $tags;
    }

    public function setCategoryId(?string $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    // --- Getters ---

    public function getId(): ?string                        { return $this->id; }
    public function getStatus(): ArticleStatus             { return $this->status; }
    public function getAuthorId(): ?string                 { return $this->authorId; }
    public function getCategoryId(): ?string               { return $this->categoryId; }
    public function getCategories(): ?array               { return $this->categories; }
    public function getTags(): array                       { return $this->tags; }
    public function getReadingTime(): int                  { return $this->readingTime; }
    public function getViews(): int                        { return $this->views; }
    public function isFeatured(): bool                     { return $this->isFeatured; }
    public function setFeatured(bool $value): void         { $this->isFeatured = $value; }
    public function setPriority(int $value): void            { $this->priority = $value; }
    public function getPriority(): int                     { return $this->priority; }
    public function getInternalNote(): ?string             { return $this->internalNote; }
    public function getUpdatedBy(): ?string                { return $this->updatedBy; }
    public function getApprovedBy(): ?string               { return $this->approvedBy; }
    public function getApprovedAt(): ?\DateTimeImmutable   { return $this->approvedAt; }
    public function getPublishedAt(): ?\DateTimeImmutable  { return $this->publishedAt; }
    public function getScheduledAt(): ?\DateTimeImmutable  { return $this->scheduledAt; }
    public function getCreatedAt(): \DateTimeImmutable     { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable     { return $this->updatedAt; }
}
