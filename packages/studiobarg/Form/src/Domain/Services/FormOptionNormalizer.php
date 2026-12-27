<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Services;

/**
 * Normalizes dynamic field option structures into a flat [value => label] map.
 */
final class FormOptionNormalizer
{
    /**
     * @param mixed $raw
     * @return array<string, string>
     */
    public static function normalize(mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $normalized = [];
        $first = reset($raw);

        if (is_array($first) && (isset($first['value']) || isset($first['label']))) {
            foreach ($raw as $item) {
                if (is_array($item)) {
                    $val = (string) ($item['value'] ?? $item['label'] ?? '');
                    if ($val === '') {
                        continue;
                    }
                    $lbl = (string) ($item['label'] ?? $item['value'] ?? $val);
                    $normalized[$val] = $lbl;
                }
            }

            return $normalized;
        }

        if (! array_is_list($raw)) {
            foreach ($raw as $k => $v) {
                $normalized[(string) $k] = is_scalar($v) ? (string) $v : (string) $k;
            }

            return $normalized;
        }

        foreach ($raw as $v) {
            if (is_scalar($v)) {
                $normalized[(string) $v] = (string) $v;
            }
        }

        return $normalized;
    }
}
