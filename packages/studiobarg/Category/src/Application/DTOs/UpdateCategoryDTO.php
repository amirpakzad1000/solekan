<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\DTOs;

final class UpdateCategoryDTO
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public readonly ?bool $isActive = null,
        public readonly ?string $parentId = null,
        public readonly array $translations = [],
        public readonly bool $hasParentId = false,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $hasParentId = array_key_exists('parent_id', $data);
        $rawParent = $data['parent_id'] ?? null;
        $parentId = is_string($rawParent) && trim($rawParent) !== '' ? trim($rawParent) : null;

        return new self(
            isActive: isset($data['is_active'])
                ? (bool) filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)
                : null,
            parentId: $parentId,
            translations: is_array($data['translations'] ?? null) ? $data['translations'] : [],
            hasParentId: $hasParentId,
        );
    }

    public function hasChanges(): bool
    {
        return $this->isActive !== null
            || $this->hasParentId
            || $this->parentId !== null
            || !empty($this->translations);
    }
}
