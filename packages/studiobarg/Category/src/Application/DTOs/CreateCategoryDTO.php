<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\DTOs;

use Studiobarg\Category\Domain\ValueObjects\Context;

final class CreateCategoryDTO
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public readonly Context $context,
        public readonly ?string $parentId,
        public readonly bool $isActive,
        public readonly array $translations = []
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $rawContext = (string) ($data['type'] ?? $data['context'] ?? Context::BLOG);
        $rawParent = $data['parent_id'] ?? null;

        return new self(
            context: Context::fromString($rawContext),
            parentId: is_string($rawParent) && trim($rawParent) !== '' ? trim($rawParent) : null,
            isActive: !isset($data['is_active'])
                || (bool) filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
            translations: is_array($data['translations'] ?? null) ? $data['translations'] : []
        );
    }
}
