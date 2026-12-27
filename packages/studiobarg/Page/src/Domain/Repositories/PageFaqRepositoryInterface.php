<?php

declare(strict_types=1);

namespace Studiobarg\Page\Domain\Repositories;

/**
 * FAQ items for a page (per locale).
 */
interface PageFaqRepositoryInterface
{
    /**
     * List FAQ items for a page and locale, ordered by sort_order.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function listByPageAndLocale(string $pageId, string $locale): array;

    /**
     * Replace all FAQ items for a page+locale: delete existing, insert new with sort_order.
     * Must run in a transaction.
     *
     * @param array<int, array{question: string, answer: string}> $items
     */
    public function replaceAll(string $pageId, string $locale, array $items): void;
}
