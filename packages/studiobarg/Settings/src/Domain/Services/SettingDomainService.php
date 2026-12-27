<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Services;

use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Enums\SettingType;

final class SettingDomainService
{
    private const SAFE_RICH_TEXT_TAGS = '<p><br><strong><em><b><i><u><span><a><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote>';

    public function castValue(mixed $value, SettingType $type): mixed
    {
        return match ($type) {
            SettingType::BOOLEAN => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            SettingType::JSON => is_string($value) ? json_decode($value, true) : $value,
            default => $value,
        };
    }

    public function serializeValue(mixed $value, SettingType $type): mixed
    {
        return $this->castValue($value, $type);
    }

    public function normalizeGroupKey(string $group, string $key): string
    {
        return str_starts_with($key, "{$group}.") ? $key : "{$group}.{$key}";
    }

    public function refreshCacheIfNeeded(Setting $setting, callable $refresh): void
    {
        $refresh();
    }

    /**
     * @param array<int, string> $rawHtmlKeys
     */
    public function isRawHtmlKey(string $key, array $rawHtmlKeys): bool
    {
        return in_array($key, $rawHtmlKeys, true);
    }

    public function isSafeUrl(string $url): bool
    {
        $trimmed = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($trimmed === '') {
            return true;
        }

        if (preg_match('/[\x00-\x20\x7F]/', $trimmed) || str_contains($trimmed, '\\') || str_starts_with($trimmed, '//')) {
            return false;
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);

        return $scheme === null || (is_string($scheme) && in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true));
    }

    public function sanitizePlainText(string $value): string
    {
        $withoutBlocks = preg_replace('/<(script|style|iframe|object|embed|svg)\b[^>]*>.*?<\/\1>/is', '', $value);
        $stripped = strip_tags((string) ($withoutBlocks ?? $value));

        return trim($stripped);
    }

    public function sanitizeRichText(string $value): string
    {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>' . $value . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);

        return $body !== null ? trim($this->safeChildren($body)) : '';
    }

    private function safeChildren(\DOMNode $node): string
    {
        $output = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText) {
                $output .= htmlspecialchars($child->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                continue;
            }
            if (! $child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'template'], true)) {
                continue;
            }
            $contents = $this->safeChildren($child);
            if (! str_contains(self::SAFE_RICH_TEXT_TAGS, '<' . $tag . '>')) {
                $output .= $contents;
                continue;
            }

            $attributes = '';
            if ($tag === 'a') {
                $href = $child->getAttribute('href');
                if ($href !== '' && $this->isSafeUrl($href)) {
                    $attributes .= ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
                }
                if ($child->hasAttribute('title')) {
                    $attributes .= ' title="' . htmlspecialchars($child->getAttribute('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
                }
            }

            $output .= '<' . $tag . $attributes . '>' . ($tag === 'br' ? '' : $contents . '</' . $tag . '>');
        }

        return $output;
    }

    public function sanitizeValue(mixed $value, SettingType $type, bool $allowRawHtml = false): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($type === SettingType::BOOLEAN) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        if ($type === SettingType::JSON) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);

                return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
            }

            return is_array($value) || is_scalar($value) ? $value : null;
        }

        if (is_string($value)) {
            if ($allowRawHtml) {
                return $value;
            }

            if ($type === SettingType::RICH_TEXT) {
                return $this->sanitizeRichText($value);
            }

            return $this->sanitizePlainText($value);
        }

        return $value;
    }
}
