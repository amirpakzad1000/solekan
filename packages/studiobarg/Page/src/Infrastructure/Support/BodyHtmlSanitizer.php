<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Support;

/**
 * Minimal server-side sanitization for page body_html (trusted admin HTML).
 * Allows safe tags; strips script, style, iframe and on* attributes.
 * Use when saving translations to reduce XSS if content is ever exposed.
 */
final class BodyHtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><h1><h2><h3><h4><h5><h6><ul><ol><li><a><strong><em><b><i><u><blockquote><img><table><thead><tbody><tr><th><td><div><span><hr>';

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }
        $stripped = strip_tags($html, self::ALLOWED_TAGS);
        return self::removeEventAttributes($stripped);
    }

    private static function removeEventAttributes(string $html): string
    {
        return (string) preg_replace('/\s+on\w+\s*=\s*["\']?[^"\'>]*["\']?/iu', '', $html);
    }
}
