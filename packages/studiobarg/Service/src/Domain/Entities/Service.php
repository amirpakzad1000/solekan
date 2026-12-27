<?php

namespace Studiobarg\Service\Domain\Entities;

use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;
use Studiobarg\Service\Domain\ValueObjects\ServiceSlug;
use DomainException;
use DateTimeImmutable;

class Service
{
    private array $translations = [];

    // مقادیر مدیا می‌توانند هنگام خواندن "رشته (URL)" و هنگام آپلود "آبجکت فایل" باشند
    private mixed $icon = null;
    private ?string $icon_id = null;
    private mixed $featured_image = null; // معادل featured_image در Spatie
    private ?string $featured_image_id = null;
    private mixed $banner = null;
    private ?string $banner_id = null;
    private mixed $demo_video = null;
    private array $gallery = [];     // آرایه‌ای از URLها (هنگام خواندن) یا فایل‌ها (هنگام آپلود)
    private array $gallery_ids = [];

    private ?string $videoUrl = null;
    private ?string $authorId = null;
    private ?DateTimeImmutable $publishedAt = null;
    private array $tags = [];
    private array $sections = [];
    private array $plans = [];

    private ServiceStatus $status;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    public function __construct(
        private ?string    $id,
        private ?string    $categoryId,
        public ?string     $title = null,
        public ?string     $slug = null,
        ServiceStatus      $status = ServiceStatus::PUBLISHED,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null
    )
    {
        $this->status = $status;
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new DateTimeImmutable();
    }

    // --- Translation Management ---

    public function addTranslation(
        string       $locale,
        string       $title,
        ?ServiceSlug $slug = null,
        ?string      $shortDescription = null,
        ?string      $description = null,
    ): void {
        $this->translations[$locale] = [
            'title'             => $title,
            'slug'              => $slug,
            'short_description' => $shortDescription,
            'description'       => $description,
        ];
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    // --- Translatable Getters ---
    // ... (متدهای این بخش بدون تغییر باقی می‌مانند) ...

    public function getTitle(string $locale = 'fa'): string
    {
        return $this->translations[$locale]['title'] ?? throw new DomainException("Translation for {$locale} not found");
    }

    public function getSlug(string $locale = 'fa'): ServiceSlug
    {
        return $this->translations[$locale]['slug'] ?? throw new DomainException("Translation for {$locale} not found");
    }

    public function getShortDescription(string $locale = 'fa'): ?string
    {
        return $this->translations[$locale]['short_description'] ?? null;
    }

    public function getDescription(string $locale = 'fa'): ?string
    {
        return $this->translations[$locale]['description'] ?? null;
    }

    public function getMetaTitle(string $locale = 'fa'): string
    {
        return $this->translations[$locale]['meta_title'] ?? '';
    }

    public function getMetaDescription(string $locale = 'fa'): string
    {
        return $this->translations[$locale]['meta_description'] ?? '';
    }

    public function getKeywords(string $locale = 'fa'): array
    {
        return $this->translations[$locale]['keywords'] ?? [];
    }

    // --- Non-Translatable Getters ---

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getCategoryId(): ?string
    {
        return $this->categoryId;
    }

    public function getAuthorId(): ?string
    {
        return $this->authorId;
    }

    public function setAuthorId(?string $authorId): void
    {
        $this->authorId = $authorId;
    }

    // خروجی متدهای مدیا mixed قرار داده شده است
    public function getIcon(): mixed
    {
        return $this->icon;
    }

    public function getIconId(): ?string
    {
        return $this->icon_id;
    }

    public function getThumbnail(): mixed
    {
        return $this->featured_image;
    }

    public function getFeaturedImageId(): ?string
    {
        return $this->featured_image_id;
    }

    public function getBanner(): mixed
    {
        return $this->banner;
    }

    public function getBannerId(): ?string
    {
        return $this->banner_id;
    }

    public function getDemoVideo(): mixed
    {
        return $this->demo_video;
    }

    public function getGallery(): array
    {
        return $this->gallery;
    }

    public function getGalleryIds(): array
    {
        return $this->gallery_ids;
    }

    public function getVideoUrl(): ?string
    {
        return $this->videoUrl;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function getStatus(): ServiceStatus
    {
        return $this->status;
    }

    public function getSections(): array
    {
        return $this->sections;
    }

    public function getPlans(): array
    {
        return $this->plans;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getPublishedAt(): ?DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?DateTimeImmutable $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }

    // --- Business Logic & Mutators ---

    public function unpublish(): void
    {
        $this->status = ServiceStatus::DRAFT;
        $this->updatedAt = new DateTimeImmutable();
    }

    // تغییر نوع ورودی‌های مدیا به mixed برای پشتیبانی از فایل‌های آپلودی (UploadedFile) لاراول
    public function updateMedia(mixed $icon, mixed $featured_image, mixed $banner, ?string $videoUrl, array $gallery = [], mixed $demo_video = null, ?string $featured_image_id = null, ?string $banner_id = null, ?array $gallery_ids = null, ?string $icon_id = null): void
    {
        $this->icon = $icon;
        $this->icon_id = $icon_id;

        // ✅ اصلاح شد: متغیرهای ورودی مستقیماً ذخیره می‌شوند
        $this->featured_image = $featured_image;
        $this->featured_image_id = $featured_image_id;
        $this->banner = $banner;
        $this->banner_id = $banner_id;
        $this->demo_video = $demo_video;

        $this->videoUrl = $videoUrl;
        $this->gallery = $gallery;
        $this->gallery_ids = $gallery_ids ?? [];
        $this->updatedAt = new DateTimeImmutable();
    }

    public function addSection(
        ?string $id,
        string $type,
        array $settings = [],
        int $order = 0,
        bool $isActive = true,
        array $translations = [],
        mixed $image = null,
        bool $removeImage = false,
        ?string $videoUrl = null,
        array $gallery = [],
        bool $removeGallery = false,
        mixed $video = null,
        bool $removeVideo = false,
        array $featureImages = [],
        array $removeFeatureImages = [],
        ?string $featuredImageId = null,
        array $galleryIds = [],
        bool $hasFeaturedImageInput = false,
        bool $hasGalleryIdsInput = false,
    ): void {
        $this->sections[] = [
            'id'                       => $id,
            'type'                     => $type,
            'order'                    => $order,
            'is_active'                => $isActive,
            'settings'                 => $settings,
            'translations'             => $translations,
            'image'                    => $image,
            'remove_image'             => $removeImage,
            'video_url'                => $videoUrl,
            'gallery'                  => $gallery,
            'remove_gallery'           => $removeGallery,
            'video'                    => $video,
            'remove_video'             => $removeVideo,
            'feature_images'           => $featureImages,
            'remove_feature_images'    => $removeFeatureImages,
            'featured_image_id'        => $featuredImageId,
            'gallery_ids'              => $galleryIds,
            'has_featured_image_input' => $hasFeaturedImageInput,
            'has_gallery_ids_input'    => $hasGalleryIdsInput,
        ];

        $this->updatedAt = new DateTimeImmutable();
    }

    public function addPlan(
        ?float  $price,
        ?float  $discountedPrice,
        ?string $billingCycle,
        bool    $isContactForPrice,
        bool    $isRecommended,
        bool    $isActive,
        int     $order,
        array   $translations = [],
        ?int    $id = null
    ): void
    {
        $this->plans[] = [
            'id' => $id,
            'price' => $price,
            'discounted_price' => $discountedPrice,
            'billing_cycle' => $billingCycle,
            'is_contact_for_price' => $isContactForPrice,
            'is_recommended' => $isRecommended,
            'is_active' => $isActive,
            'order' => $order,
            'translations' => $translations
        ];
    }

    public function clearTranslations(): void
    {
        $this->translations = [];
    }

    public function clearPlans(): void
    {
        $this->plans = [];
    }

    public function clearSections(): void
    {
        $this->sections = [];
    }

    public function changeCategory($categoryId): void
    {
        $this->categoryId = $categoryId;
    }
}
