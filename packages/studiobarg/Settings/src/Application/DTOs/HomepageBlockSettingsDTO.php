<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\DTOs;

/**
 * DTO for persisted homepage block settings (blocks A, B, C).
 *
 * Block A: Latest Sale Residential (one or more category subtrees + limit).
 * Block B: Latest Rentals (one or more category subtrees + limit).
 * Block C: Our Listing tabs (SALE only, order by views). Categories selected = tabs; per-tab limit.
 *
 * blockACategoryIds / blockBCategoryIds / blockCCategoryIds: admin can select multiple categories.
 */
final readonly class HomepageBlockSettingsDTO
{
    /**
     * @param  array<int, string>  $blockACategoryIds  Category IDs under SALE branch (multiple allowed).
     * @param  array<int, string>  $blockBCategoryIds  Category IDs under RENTAL branch (multiple allowed).
     * @param  array<int, string>  $blockCCategoryIds  Category IDs under SALE branch for listing tabs (multiple allowed).
     */
    public function __construct(
        public array $blockACategoryIds = [],
        public int $blockALimit = 10,
        public array $blockBCategoryIds = [],
        public int $blockBLimit = 10,
        public array $blockCCategoryIds = [],
        public int $blockCPerTabLimit = 6,
    ) {
    }

    /**
     * Build from settings group array (e.g. from repository findByGroup('homepage') mapped to [key => ['value' => ..., 'type' => ...]]).
     * Keys may be full (homepage.block_a_category_ids) or short (block_a_category_ids).
     * Supports JSON array value for block_a_category_ids / block_b_category_ids; falls back to single block_a_category_id / block_b_category_id.
     *
     * @param  array<string, array{value?: mixed, type?: string}>  $homepageGroup
     */
    public static function fromSettingsGroup(array $homepageGroup): self
    {
        $get = static function (string $shortKey, mixed $default) use ($homepageGroup): mixed {
            $fullKey = 'homepage.' . $shortKey;
            $v = $homepageGroup[$fullKey]['value'] ?? $homepageGroup[$shortKey]['value'] ?? $default;
            return $v === '' || $v === null ? $default : $v;
        };

        $blockAIds = self::parseCategoryIds($get('block_a_category_ids', null), $get('block_a_category_id', null));
        $blockBIds = self::parseCategoryIds($get('block_b_category_ids', null), $get('block_b_category_id', null));
        $blockCIds = self::parseCategoryIds($get('block_c_category_ids', null), $get('block_c_category_id', null));

        return new self(
            blockACategoryIds: $blockAIds,
            blockALimit: (int) $get('block_a_limit', 10),
            blockBCategoryIds: $blockBIds,
            blockBLimit: (int) $get('block_b_limit', 10),
            blockCCategoryIds: $blockCIds,
            blockCPerTabLimit: (int) $get('block_c_per_tab_limit', 6),
        );
    }

    /**
     * @return array<int, string>
     */
    private static function parseCategoryIds(mixed $idsValue, mixed $legacySingleId): array
    {
        if ($idsValue !== null && $idsValue !== '') {
            if (is_string($idsValue)) {
                $decoded = json_decode($idsValue, true);
                if (is_array($decoded)) {
                    $filtered = array_values(array_filter(array_map('strval', $decoded)));
                    if ($filtered !== []) {
                        return $filtered;
                    }
                }
            }
            if (is_array($idsValue)) {
                $filtered = array_values(array_filter(array_map('strval', $idsValue)));
                if ($filtered !== []) {
                    return $filtered;
                }
            }
        }
        if ($legacySingleId !== null && $legacySingleId !== '') {
            return [(string) $legacySingleId];
        }
        return [];
    }
}
