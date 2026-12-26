<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Support;

use Illuminate\Http\Request;

/** Bound the public list inputs without changing admin/API query defaults. */
final class ArticleListFilters
{
    public static function perPage(Request $request): int
    {
        $raw = $request->input('per_page', 12);
        $value = is_scalar($raw) ? filter_var($raw, FILTER_VALIDATE_INT) : false;

        return $value === false ? 12 : max(1, min(48, $value));
    }

    public static function search(Request $request, string $key): ?string
    {
        $value = $request->input($key);
        if (!is_string($value)) {
            return null;
        }

        $value = trim(mb_substr($value, 0, 200));

        return $value === '' ? null : $value;
    }

    public static function identifier(Request $request, string $key): ?string
    {
        $value = $request->input($key);
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $value = trim((string) $value);
        return $value !== '' && strlen($value) <= 64 ? $value : null;
    }
}
