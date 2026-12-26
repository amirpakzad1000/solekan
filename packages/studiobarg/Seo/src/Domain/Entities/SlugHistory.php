<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Entities;

final class SlugHistory
{
    private string $id;
    private string $seoMetaId;
    private string $oldSlug;
    private string $newSlug;
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $seoMetaId,
        string $oldSlug,
        string $newSlug
    ) {
        $this->id = $id;
        $this->seoMetaId = $seoMetaId;
        $this->oldSlug = $oldSlug;
        $this->newSlug = $newSlug;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function id(): string
    {
        return $this->id;
    }

    public function seoMetaId(): string
    {
        return $this->seoMetaId;
    }

    public function oldSlug(): string
    {
        return $this->oldSlug;
    }

    public function newSlug(): string
    {
        return $this->newSlug;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

