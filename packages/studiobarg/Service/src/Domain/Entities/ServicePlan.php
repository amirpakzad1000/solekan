<?php

namespace Studiobarg\Service\Domain\Entities;

use Studiobarg\Service\Domain\ValueObjects\BillingCycle;
use InvalidArgumentException;
use DateTimeImmutable;

class ServicePlan
{
    public function __construct(
        private ?string $id,
        private string $serviceId, // رفرنس به سرویس والد

        // --- فیلدهای محتوایی (قابل ترجمه) ---
        private string $title, // مثلا: استاندارد، حرفه‌ای، سازمانی
        private ?string $description, // توضیح کوتاه زیر عنوان پلن
        private array $features, // لیست ویژگی ها (آرایه ای از رشته ها)

        // دکمه اختصاصی این پلن (قابل ترجمه)
        private ?string $buttonText,
        private ?string $buttonLink,

        // --- فیلدهای مالی و بیزینسی (Global - غیر قابل ترجمه) ---
        private float $price, // قیمت اصلی
        private ?float $discountedPrice, // قیمت با تخفیف
        private BillingCycle $billingCycle, // دوره پرداخت
        private bool $isContactForPrice, // اگر true باشد، به جای قیمت مینویسد "تماس بگیرید"

        // --- منطق نمایش (UI/UX) ---
        private bool $isRecommended, // برای برجسته کردن پلن (مثلا رنگ متفاوت یا روبان "پیشنهاد ما")
        private int $order, // ترتیب نمایش پلن ها از چپ به راست
        private bool $isActive,

        // تنظیمات توسعه پذیر برای آینده (مثلا آیکون اختصاصی پلن یا رنگ بک گراند)
        private array $settings,

        // زمان‌ها
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt
    ) {
        if ($this->price < 0 || ($this->discountedPrice !== null && $this->discountedPrice < 0)) {
            throw new InvalidArgumentException('Price cannot be negative.');
        }

        if ($this->discountedPrice !== null && $this->discountedPrice >= $this->price) {
            throw new InvalidArgumentException('Discounted price must be less than the regular price.');
        }

        if ($this->order < 0) {
            throw new InvalidArgumentException('Plan order cannot be negative.');
        }
    }

    // --- Getters ---

    public function getId(): ?string { return $this->id; }
    public function getServiceId(): string { return $this->serviceId; }

    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getFeatures(): array { return $this->features; }

    public function getButtonText(): ?string { return $this->buttonText; }
    public function getButtonLink(): ?string { return $this->buttonLink; }

    public function getPrice(): float { return $this->price; }
    public function getDiscountedPrice(): ?float { return $this->discountedPrice; }
    public function getBillingCycle(): BillingCycle { return $this->billingCycle; }
    public function isContactForPrice(): bool { return $this->isContactForPrice; }

    public function isRecommended(): bool { return $this->isRecommended; }
    public function getOrder(): int { return $this->order; }
    public function isActive(): bool { return $this->isActive; }

    public function getSettings(): array { return $this->settings; }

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

    public function makeRecommended(): void
    {
        $this->isRecommended = true;
    }

    public function removeRecommended(): void
    {
        $this->isRecommended = false;
    }

    public function applyDiscount(float $newDiscountedPrice): void
    {
        if ($newDiscountedPrice >= $this->price) {
            throw new InvalidArgumentException('Discounted price must be less than regular price.');
        }
        $this->discountedPrice = $newDiscountedPrice;
    }

    public function removeDiscount(): void
    {
        $this->discountedPrice = null;
    }

    public function changePrice(float $newPrice): void
    {
        if ($newPrice < 0) {
            throw new InvalidArgumentException('Price cannot be negative.');
        }
        $this->price = $newPrice;

        // اگر قیمت جدید از قیمت تخفیف خورده قبلی کمتر شد، تخفیف را حذف میکنیم تا باگ منطقی پیش نیاید
        if ($this->discountedPrice !== null && $this->price <= $this->discountedPrice) {
            $this->discountedPrice = null;
        }
    }

    // آپدیت فیلدهای ترجمه پذیر
    public function updateContent(
        string $title,
        ?string $description,
        array $features,
        ?string $buttonText,
        ?string $buttonLink
    ): void {
        $this->title = $title;
        $this->description = $description;
        $this->features = $features; // لیست فیچرها به زبان جاری
        $this->buttonText = $buttonText;
        $this->buttonLink = $buttonLink;
    }
}
