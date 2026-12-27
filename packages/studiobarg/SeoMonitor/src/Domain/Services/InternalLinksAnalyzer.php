<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Services;

final class InternalLinksAnalyzer
{
    public function findBrokenLinks(?array $internalLinks, string $slug): array
    {
        if (empty($internalLinks)) {
            return [];
        }

        $broken = [];
        foreach (['parents', 'siblings', 'related'] as $type) {
            if (!isset($internalLinks[$type]) || !is_array($internalLinks[$type])) {
                continue;
            }

            foreach ($internalLinks[$type] as $link) {
                if (empty($link['url'])) {
                    $broken[] = [
                        'slug' => $slug,
                        'link_type' => $type,
                        'link_title' => $link['title'] ?? 'unknown',
                    ];
                }
            }
        }

        return $broken;
    }

    public function hasParentOrSiblingLinks(?array $internalLinks): bool
    {
        if (empty($internalLinks)) {
            return false;
        }

        $parents = $internalLinks['parents'] ?? [];
        $siblings = $internalLinks['siblings'] ?? [];

        return !empty($parents) || !empty($siblings);
    }
}

