<?php


namespace Studiobarg\Service\Domain\Entities;

use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;
use Studiobarg\Service\Domain\ValueObjects\ServiceSlug;

class ServiceTranslation
{
    private $tags;

    public function __construct(
        private ?string             $id,
        private string              $title,
        private ServiceSlug         $slug,
        private string              $description,
        private ServiceStatus       $status,
        private array               $categories,
        private ?string             $categoryId,
        private string              $short_description,
    )
    {
        if (empty(trim($title))) {
            throw new \InvalidArgumentException('Service title cannot be empty');
        }
        if (empty(trim($description))) {
            throw new \InvalidArgumentException('Service body cannot be empty');
        }
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): ServiceSlug
    {
        return $this->slug;
    }

    public function getCategoryId(): ?string
    {
        return $this->categoryId;
    }

    public function getShort_description(): string
    {
        return $this->short_description;
    }

    public function getStatus(): ServiceStatus
    {
        return $this->status;
    }

    public function getDescription(): string
    {
        return $this->description;
    }


    public function getCategories(): array
    {
        return $this->categories;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function canBePublished(): ServiceStatus
    {
        return ServiceStatus::DRAFT;
    }

    public function unpublish(): void
    {
        $this->status = ServiceStatus::DRAFT;
    }

    public function updateTitle(string $title): void
    {
        $this->title = $title;
    }

    public function updateSlug(ServiceSlug $slug): void
    {
        $this->slug = $slug;
    }

    public function updateDescription(string $desc): void
    {
        $this->description = $desc;
    }
}

