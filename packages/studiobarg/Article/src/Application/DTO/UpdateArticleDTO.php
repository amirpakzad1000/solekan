<?php


declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

final class UpdateArticleDTO
{
    public function __construct(
        public readonly string|int          $id,
        public readonly ?string             $title = null,
        public readonly ?string             $slug = null,
        public readonly ?string             $description = null,
        public readonly ?string             $content = null,
        public readonly ?array              $bodyDelta = null,
        public readonly ?string             $status = null,
        public readonly ?string             $provider = null,
        public readonly ?string             $categoryId = null,
        public readonly ?\DateTimeImmutable $publishedAt = null,
        public readonly ?array              $translations = null, // [locale => [...]] or array of payloads
    )
    {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)$data['id'],
            title: $data['title'] ?? null,
            slug: $data['slug'] ?? null,
            description: $data['description'] ?? null,
            content: $data['content'] ?? null,
            bodyDelta: self::normalizeBodyDelta($data['bodyDelta'] ?? null),
            status: $data['status'] ?? null,
            provider: $data['provider'] ?? null,
            categoryId: isset($data['categoryId']) ? (string)$data['categoryId'] : null,
            publishedAt: self::normalizePublishedAt($data['publishedAt'] ?? null),
            translations: isset($data['translations']) && is_array($data['translations'])
                ? $data['translations']
                : null,
        );
    }

    private static function normalizeBodyDelta(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private static function normalizePublishedAt(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        if (is_string($value)) {
            try {
                return new \DateTimeImmutable($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
