<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\DTOs;

/**
 * View model for rendering a static page on the front (slug+locale).
 * Contains everything views need; no DB queries in Blade.
 * Media-ready: hero_image_url, gallery_image_urls, sectionImages (About page only), faqs (Contact page).
 */
final readonly class PageForFrontViewModel
{
    public function __construct(
        public string $slug,
        public string $locale,
        public string $title,
        public ?string $bodyHtml,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public ?string $heroImageUrl,
        /** @var list<string> */
        public array $galleryImageUrls,
        /** @var array<string,string> Section image key => URL (only for about-us) */
        public array $sectionImages,
        /** @var list<array{question: string, answer: string}> FAQ items (only for contact-us when set) */
        public array $faqs,
        public ?\DateTimeInterface $updatedAt,
    ) {
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'locale' => $this->locale,
            'title' => $this->title,
            'body_html' => $this->bodyHtml,
            'seo_title' => $this->seoTitle,
            'seo_description' => $this->seoDescription,
            'hero_image_url' => $this->heroImageUrl,
            'gallery_image_urls' => $this->galleryImageUrls,
            'section_images' => $this->sectionImages,
            'faqs' => $this->faqs,
            'updated_at' => $this->updatedAt?->format(\DateTimeInterface::ATOM),
        ];
    }

    public static function fromArray(array $data): self
    {
        $updatedAt = isset($data['updated_at']) && $data['updated_at'] !== null
            ? \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $data['updated_at']) ?: null
            : null;

        return new self(
            slug: $data['slug'],
            locale: $data['locale'],
            title: $data['title'],
            bodyHtml: $data['body_html'] ?? null,
            seoTitle: $data['seo_title'] ?? null,
            seoDescription: $data['seo_description'] ?? null,
            heroImageUrl: $data['hero_image_url'] ?? null,
            galleryImageUrls: $data['gallery_image_urls'] ?? [],
            sectionImages: $data['section_images'] ?? [],
            faqs: $data['faqs'] ?? [],
            updatedAt: $updatedAt,
        );
    }
}
