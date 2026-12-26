<?php
// Studiobarg/Slug/Domain/Entities/Slug.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Entities;

use Studiobarg\Slug\Domain\Enums\SlugStatus;
use Studiobarg\Slug\Domain\Events\SlugGenerated;
use Studiobarg\Slug\Domain\Events\SlugUpdated;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugValue;

final class Slug
{
    private array $domainEvents = [];

    private function __construct(
        private readonly ?string    $id,        // تغییر به string
        private readonly string     $modelType,
        private readonly string     $modelId,   // تغییر به string
        private SlugValue           $value,
        private readonly SlugLocale $locale,
        private SlugStatus          $status,
        private readonly \DateTimeImmutable $createdAt,
        private \DateTimeImmutable          $updatedAt,
    ) {}

    public static function create(
        string     $modelType,
        string     $modelId,      // تغییر به string
        SlugValue  $value,
        SlugLocale $locale,
    ): self {
        $now  = new \DateTimeImmutable();
        $slug = new self(
            id:        null, // در لایه اینفراستراکچر یا اینجا با UUID پر می‌شود
            modelType: $modelType,
            modelId:   $modelId,
            value:     $value,
            locale:    $locale,
            status:    SlugStatus::Active,
            createdAt: $now,
            updatedAt: $now,
        );

        $slug->recordEvent(new SlugGenerated(
            modelType: $modelType,
            modelId:   $modelId,
            slug:      $value->toString(),
            locale:    $locale->toString(),
        ));

        return $slug;
    }

    public function update(SlugValue $newValue): void
    {
        $oldValue    = $this->value;
        $this->value = $newValue;
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new SlugUpdated(
            modelType: $this->modelType,
            modelId:   $this->modelId,
            oldSlug:   $oldValue->toString(),
            newSlug:   $newValue->toString(),
            locale:    $this->locale->toString(),
        ));
    }

    public function deactivate(): void
    {
        $this->status    = SlugStatus::Inactive;
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ─── Getters ────────────────────────────────────────────
    public function getId(): ?string             { return $this->id; }        // تغییر خروجی به string
    public function getModelType(): string       { return $this->modelType; }
    public function getModelId(): string         { return $this->modelId; }   // تغییر خروجی به string
    public function getValue(): SlugValue        { return $this->value; }
    public function getLocale(): SlugLocale      { return $this->locale; }
    public function getStatus(): SlugStatus      { return $this->status; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    // ─── Domain Events ───────────────────────────────────────
    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function pullDomainEvents(): array
    {
        $events            = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    public static function reconstitute(
        ?string            $id,         // تغییر به string
        string             $modelType,
        string             $modelId,    // تغییر به string
        SlugValue          $value,
        SlugLocale         $locale,
        SlugStatus         $status,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            id:        $id,
            modelType: $modelType,
            modelId:   $modelId,
            value:     $value,
            locale:    $locale,
            status:    $status,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }
}