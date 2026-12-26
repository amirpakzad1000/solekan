<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Entities;

use Studiobarg\Tag\Domain\Events\TagCreated;
use Studiobarg\Tag\Domain\Events\TagDeleted;
use Studiobarg\Tag\Domain\Events\TagUpdated;

final class Tag
{
    /** @var array<string, TagTranslation> */
    private array $translations = [];

    private array $domainEvents = [];

    private function __construct(
        private readonly string $id,
    ) {}

    /**
     * متد کارخانه (Factory) برای ساخت یک تگ کاملاً جدید
     */
    public static function create(string $id, array $translationsData): self
    {
        $tag = new self($id);

        foreach ($translationsData as $locale => $data) {
            if (empty($data['name']) || trim((string) $data['name']) === '') {
                continue;
            }

            $tag->addTranslation(new TagTranslation(
                locale: (string) $locale,
                name: trim((string) $data['name']),
                description: $data['description'] ?? null,
                seoTitle: $data['seo_title'] ?? null,
                seoDescription: $data['seo_description'] ?? null,
            ));
        }

        if ($tag->translations === []) {
            throw new \InvalidArgumentException('A tag requires at least one named translation.');
        }

        $tag->recordEvent(new TagCreated($id, $translationsData));

        return $tag;
    }

    /**
     * بروزرسانی دیتای تگ
     */
    public function update(array $translationsData): void
    {
        // Do not change the existing entity if new translations are invalid.
        $updated = [];

        foreach ($translationsData as $locale => $data) {
            if (empty($data['name']) || trim((string) $data['name']) === '') {
                continue;
            }

            $updated[(string) $locale] = new TagTranslation(
                locale: (string) $locale,
                name: trim((string) $data['name']),
                description: $data['description'] ?? null,
                seoTitle: $data['seo_title'] ?? null,
                seoDescription: $data['seo_description'] ?? null,
            );
        }

        if ($updated === []) {
            throw new \InvalidArgumentException('A tag requires at least one named translation.');
        }
        $this->translations = $updated;

        $this->recordEvent(new TagUpdated($this->id, $translationsData));
    }

    /**
     * حذف تگ
     */
    public function delete(): void
    {
        $this->recordEvent(new TagDeleted($this->id));
    }

    /**
     * افزودن یک آبجکت ترجمه به آرایه ترجمه‌های تگ
     */
    public function addTranslation(TagTranslation $translation): void
    {
        $this->translations[$translation->locale] = $translation;
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @return array<string, TagTranslation>
     */
    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function getTranslation(string $locale): ?TagTranslation
    {
        return $this->translations[$locale] ?? null;
    }

    public function getName(string $locale, bool $fallback = true): string
    {
        if (isset($this->translations[$locale]) && trim($this->translations[$locale]->name) !== '') {
            return trim($this->translations[$locale]->name);
        }

        if ($fallback) {
            foreach ($this->translations as $translation) {
                if (trim($translation->name) !== '') {
                    return trim($translation->name);
                }
            }
        }

        return '';
    }

    // --- Domain Events Management ---

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function pullEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    // --- Reconstitution (برای استفاده در Repository) ---

    /**
     * بازسازی موجودیت تگ از روی دیتای دیتابیس (بدون تولید رویداد جدید)
     *
     * @param string $id
     * @param TagTranslation[] $translations
     */
    public static function reconstitute(string $id, array $translations): self
    {
        $tag = new self($id);

        foreach ($translations as $translation) {
            $tag->addTranslation($translation);
        }

        return $tag;
    }
}