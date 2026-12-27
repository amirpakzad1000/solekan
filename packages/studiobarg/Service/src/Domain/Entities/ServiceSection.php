<?php

namespace Studiobarg\Service\Domain\Entities;

use Studiobarg\Service\Domain\ValueObjects\SectionLayout;
use InvalidArgumentException;
use DateTimeImmutable;

class ServiceSection
{
    public function __construct(
        private ?string $id,
        private string $serviceId, // رفرنس به Aggregate Root (Service)

        // فیلدهای محتوایی (قابل ترجمه)
        private string $title,
        private ?string $subtitle,
        private ?string $body,

        // دکمه اقدام (Call to Action - قابل ترجمه)
        private ?string $buttonText,
        private ?string $buttonLink,

        // مدیا
        private ?string $image,
        private ?string $videoUrl,

        // منطق نمایش و ساختار
        private SectionLayout $layout,
        private int $order, // ترتیب نمایش در صفحه
        private bool $isActive,

        // تنظیمات دلخواه و توسعه پذیر (Extensible)
        // مثلا: ['bg_color' => '#f5f5f5', 'css_class' => 'mt-5', 'is_dark' => true]
        private array $settings,

        // زمان‌ها
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt
    ) {
        if ($this->order < 0) {
            throw new InvalidArgumentException('Section order cannot be negative.');
        }
    }

    // --- Getters ---

    public function getId(): ?string { return $this->id; }
    public function getServiceId(): string { return $this->serviceId; }

    public function getTitle(): string { return $this->title; }
    public function getSubtitle(): ?string { return $this->subtitle; }
    public function getBody(): ?string { return $this->body; }

    public function getButtonText(): ?string { return $this->buttonText; }
    public function getButtonLink(): ?string { return $this->buttonLink; }

    public function getImage(): ?string { return $this->image; }
    public function getVideoUrl(): ?string { return $this->videoUrl; }

    public function getLayout(): SectionLayout { return $this->layout; }
    public function getOrder(): int { return $this->order; }
    public function isActive(): bool { return $this->isActive; }

    public function getSettings(): array { return $this->settings; }
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): DateTimeImmutable { return $this->updatedAt; }

    // --- Business Logic & Mutators ---

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    public function changeOrder(int $newOrder): void
    {
        if ($newOrder < 0) {
            throw new InvalidArgumentException('Order must be zero or positive.');
        }
        $this->order = $newOrder;
    }

    public function updateLayout(SectionLayout $layout): void
    {
        $this->layout = $layout;
    }

    public function updateSettings(array $newSettings): void
    {
        // مرج کردن تنظیمات جدید با قبلی ها
        $this->settings = array_merge($this->settings, $newSettings);
    }

    public function updateContent(
        string $title,
        ?string $subtitle,
        ?string $body,
        ?string $buttonText,
        ?string $buttonLink
    ): void {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->body = $body;
        $this->buttonText = $buttonText;
        $this->buttonLink = $buttonLink;
    }
}
