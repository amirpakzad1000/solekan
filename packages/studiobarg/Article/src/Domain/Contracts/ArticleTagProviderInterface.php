<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleTagProviderInterface
{
    /**
     * Resolves or ingests a tag string / ID into a valid Tag ID.
     */
    public function resolveTagId(string $tagValue, string $locale): string;

    /**
     * Resolves or ingests an array of tag strings / IDs into valid Tag IDs.
     *
     * @param array<int, string> $tags
     * @return array<int, string>
     */
    public function resolveTagIds(array $tags, string $locale): array;

    /**
     * Resolves localized tag data (id, name, slug) for an article's assigned tags.
     *
     * @param array<int, string> $rawTags
     * @return array<int, array{id: string, name: string, slug: string}>
     */
    public function getTagsForArticle(array $rawTags, string $locale): array;

    /**
     * Returns tag suggestions for Select2 autocomplete options in Admin forms.
     * When locale is null, returns bilingual display labels e.g. "دیجیتال مارکتینگ (Digital Marketing)".
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function getAllTagsForSelect(?string $locale = null, int $limit = 100): array;

    /**
     * Returns selected tag options with localized or bilingual labels for Admin edit form.
     * When locale is null, returns bilingual display labels e.g. "دیجیتال مارکتینگ (Digital Marketing)".
     *
     * @param array<int, string> $tagIds
     * @param string|null $locale When null, returns bilingual labels.
     * @param bool $onlyWithTranslation When true, only returns tags that have a translation for $locale.
     * @return array<int, array{id: string, name: string}>
     */
    public function getSelectedTagsForArticle(array $tagIds, ?string $locale = null, bool $onlyWithTranslation = false): array;

    /**
     * Resolves a tag ID by its active slug.
     */
    public function findTagIdBySlug(string $slug, string $locale): ?string;

    /**
     * Resolves tag display details (id, name, slug) by slug.
     *
     * @return array{id: string, name: string, slug: string}|null
     */
    public function findTagBySlug(string $slug, string $locale): ?array;

    /**
     * Resolves a tag model or entity by ID.
     */
    public function findTagModelById(string $id): mixed;

    /**
     * Resolves a tag for route-model binding (by slug or ID).
     */
    public function resolveRouteBinding(mixed $value, string $locale): mixed;

    /**
     * Paginated tags for admin listing.
     */
    public function paginateTags(string $locale, ?string $search = null, int $perPage = 20): mixed;

    /**
     * Creates a new tag with multi-locale translations and active slug.
     *
     * @param array<string, array{name: string, slug?: string|null, description?: string|null}> $translations
     */
    public function createTag(array $translations): string;

    /**
     * Updates an existing tag and its translations/slugs.
     *
     * @param array<string, array{name: string, slug?: string|null, description?: string|null}> $translations
     */
    public function updateTag(string $tagId, array $translations): void;

    /**
     * Deletes a tag, its translations, and its slugs.
     */
    public function deleteTag(string $tagId): void;
}
