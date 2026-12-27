<?php

declare(strict_types=1);

namespace Studiobarg\Page\Domain\Entities;

use Studiobarg\Page\Domain\ValueObjects\PageSlug;

class Page
{
    private ?string $id = null;
    private string $title;
    private PageSlug $slug;
    private ?string $content;
    private string $template;
    private ?\DateTimeImmutable $createdAt = null;
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct(
        string $title,
        PageSlug $slug,
        ?string $content = null,
        ?string $id = null,
        string $template = 'default'
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->slug = $slug;
        $this->content = $content;
        $this->template = $template;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): PageSlug
    {
        return $this->slug;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateTitle(string $title): void
    {
        $this->title = $title;
    }

    public function updateSlug(PageSlug $slug): void
    {
        $this->slug = $slug;
    }

    public function updateContent(?string $content): void
    {
        $this->content = $content;
    }

    public function updateTemplate(string $template): void
    {
        $this->template = $template;
    }

    public function setTimestamps(?\DateTimeImmutable $createdAt = null, ?\DateTimeImmutable $updatedAt = null): void
    {
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getExcerpt(int $length = 160): string
    {
        $content = strip_tags($this->content ?? '');
        return mb_substr($content, 0, $length);
    }
}
