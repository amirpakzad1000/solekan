<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

/**
 * EditorJsSanitizer
 *
 * Validates Editor.js JSON schema and strictly sanitizes block contents to prevent XSS,
 * malicious protocols (javascript:, data:), invalid block types, and arbitrary attributes.
 */
final class EditorJsSanitizer
{
    private const ALLOWED_BLOCK_TYPES = [
        'header',
        'paragraph',
        'list',
        'quote',
        'delimiter',
        'table',
        'image',
        'twoCol',
        'gallery',
    ];

    private const ALLOWED_TAGS = '<b><strong><i><em><u><s><strike><mark><code><br><a><p><span>';

    /**
     * Sanitize Editor.js JSON or array payload.
     *
     * @param array|string|null $payload
     * @return array{time: int, blocks: array<int, array>, version: string}
     */
    public function sanitize(array|string|null $payload): array
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : null;
        }

        if (!is_array($payload) || !isset($payload['blocks']) || !is_array($payload['blocks'])) {
            return [
                'time'    => (int) (isset($payload['time']) ? $payload['time'] : (time() * 1000)),
                'blocks'  => [],
                'version' => '2.31.7',
            ];
        }

        $cleanBlocks = [];

        foreach ($payload['blocks'] as $rawBlock) {
            if (!is_array($rawBlock) || empty($rawBlock['type']) || !is_string($rawBlock['type'])) {
                continue;
            }

            $type = trim($rawBlock['type']);
            if (!in_array($type, self::ALLOWED_BLOCK_TYPES, true)) {
                continue;
            }

            $data = is_array($rawBlock['data'] ?? null) ? $rawBlock['data'] : [];
            $sanitizedData = $this->sanitizeBlockData($type, $data);

            if ($sanitizedData === null) {
                continue;
            }

            $block = [
                'id'   => isset($rawBlock['id']) && is_string($rawBlock['id']) ? substr(strip_tags($rawBlock['id']), 0, 64) : null,
                'type' => $type,
                'data' => $sanitizedData,
            ];

            if (isset($rawBlock['tunes']) && is_array($rawBlock['tunes'])) {
                $block['tunes'] = $this->sanitizeTunes($rawBlock['tunes']);
            }

            $cleanBlocks[] = array_filter($block, static fn ($v) => $v !== null);
        }

        return [
            'time'    => (int) ($payload['time'] ?? (time() * 1000)),
            'blocks'  => $cleanBlocks,
            'version' => (string) ($payload['version'] ?? '2.31.7'),
        ];
    }

    /**
     * Sanitize data based on block type.
     */
    private function sanitizeBlockData(string $type, array $data): ?array
    {
        switch ($type) {
            case 'header':
                $level = isset($data['level']) ? (int) $data['level'] : 2;
                if ($level < 1 || $level > 6) {
                    $level = 2;
                }
                return [
                    'text'  => $this->cleanHtml((string) ($data['text'] ?? '')),
                    'level' => $level,
                ];

            case 'paragraph':
                $text = $this->cleanHtml((string) ($data['text'] ?? ''));
                return [
                    'text' => $text,
                ];

            case 'list':
                $style = isset($data['style']) && $data['style'] === 'ordered' ? 'ordered' : 'unordered';
                $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
                $cleanItems = [];

                foreach ($rawItems as $item) {
                    if (is_string($item)) {
                        $clean = $this->cleanHtml($item);
                        if ($clean !== '') {
                            $cleanItems[] = $clean;
                        }
                    } elseif (is_array($item) && isset($item['content'])) {
                        $clean = $this->cleanHtml((string) $item['content']);
                        $cleanItems[] = ['content' => $clean];
                    }
                }

                return [
                    'style' => $style,
                    'items' => $cleanItems,
                ];

            case 'quote':
                return [
                    'text'      => $this->cleanHtml((string) ($data['text'] ?? '')),
                    'caption'   => $this->cleanPlainText((string) ($data['caption'] ?? '')),
                    'alignment' => in_array($data['alignment'] ?? '', ['left', 'center', 'right'], true) ? $data['alignment'] : 'right',
                ];

            case 'delimiter':
                return [];

            case 'table':
                $withHeadings = (bool) ($data['withHeadings'] ?? false);
                $rawContent = is_array($data['content'] ?? null) ? $data['content'] : [];
                $cleanContent = [];

                foreach ($rawContent as $row) {
                    if (!is_array($row)) continue;
                    $cleanRow = [];
                    foreach ($row as $cell) {
                        $cleanRow[] = $this->cleanHtml((string) $cell);
                    }
                    $cleanContent[] = $cleanRow;
                }

                return [
                    'withHeadings' => $withHeadings,
                    'content'      => $cleanContent,
                ];

            case 'image':
                $rawUrl = $data['file']['url'] ?? ($data['url'] ?? '');
                $cleanUrl = $this->validateUrl((string) $rawUrl);
                $mediaId = $this->sanitizeMediaId($data['file']['id'] ?? ($data['mediaId'] ?? null));

                if (!$cleanUrl && !$mediaId) {
                    return null;
                }

                return [
                    'file'           => array_filter(['url' => $cleanUrl, 'id' => $mediaId]),
                    'url'            => $cleanUrl ?: '',
                    'mediaId'        => $mediaId,
                    'caption'        => $this->cleanPlainText((string) ($data['caption'] ?? '')),
                    'alt'            => $this->cleanPlainText((string) ($data['alt'] ?? '')),
                    'withBorder'     => (bool) ($data['withBorder'] ?? false),
                    'withBackground' => (bool) ($data['withBackground'] ?? false),
                    'stretched'      => (bool) ($data['stretched'] ?? false),
                ];

            case 'twoCol':
                $rawUrl = (string) ($data['url'] ?? '');
                $cleanUrl = $this->validateUrl($rawUrl);
                $mediaId = $this->sanitizeMediaId($data['mediaId'] ?? ($data['id'] ?? null));

                $layout = ($data['layout'] ?? '') === 'image-right' ? 'image-right' : 'image-left';

                $rawWidth = (string) ($data['mediaWidth'] ?? '40%');
                $mediaWidth = preg_match('/^(100|[1-9][0-9]?)%$/', $rawWidth) || preg_match('/^[1-9][0-9]{1,3}px$/', $rawWidth)
                    ? $rawWidth
                    : '40%';

                $text = $this->cleanHtml((string) ($data['text'] ?? ''));

                return [
                    'url'        => $cleanUrl ?: '',
                    'mediaId'    => $mediaId,
                    'alt'        => $this->cleanPlainText((string) ($data['alt'] ?? '')),
                    'caption'    => $this->cleanPlainText((string) ($data['caption'] ?? '')),
                    'layout'     => $layout,
                    'mediaWidth' => $mediaWidth,
                    'text'       => $text,
                ];

            case 'gallery':
                $columns = (int) ($data['columns'] ?? 3);
                if ($columns < 2 || $columns > 4) {
                    $columns = 3;
                }

                $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
                $cleanItems = [];

                foreach ($rawItems as $item) {
                    if (!is_array($item)) continue;
                    $url = $this->validateUrl((string) ($item['url'] ?? ''));
                    $mediaId = $this->sanitizeMediaId($item['mediaId'] ?? ($item['id'] ?? null));
                    if (!$url && !$mediaId) continue;

                    $cleanItems[] = [
                        'url'     => $url ?: '',
                        'mediaId' => $mediaId,
                        'alt'     => $this->cleanPlainText((string) ($item['alt'] ?? '')),
                        'caption' => $this->cleanPlainText((string) ($item['caption'] ?? '')),
                    ];
                }

                return [
                    'columns' => $columns,
                    'items'   => $cleanItems,
                ];

            default:
                return null;
        }
    }

    /**
     * Sanitize tunes (e.g. alignmentTune).
     */
    private function sanitizeTunes(array $tunes): array
    {
        $clean = [];

        if (isset($tunes['alignmentTune']) && is_array($tunes['alignmentTune'])) {
            $align = $tunes['alignmentTune']['alignment'] ?? null;
            $dir = $tunes['alignmentTune']['direction'] ?? null;

            $validAlign = in_array($align, ['right', 'center', 'left', 'justify'], true) ? $align : null;
            $validDir = in_array($dir, ['rtl', 'ltr'], true) ? $dir : null;

            if ($validAlign || $validDir) {
                $clean['alignmentTune'] = array_filter([
                    'alignment' => $validAlign,
                    'direction' => $validDir,
                ]);
            }
        }

        return $clean;
    }

    /**
     * Strips dangerous tags and ensures links are secure.
     */
    public function cleanHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // 1. Strip script and style tags along with their inner content
        $html = preg_replace('#<(script|style)\b[^>]*>(.*?)</\1>#is', '', $html) ?? $html;

        // 2. Strip all disallowed tags
        $stripped = strip_tags($html, self::ALLOWED_TAGS);

        // 3. Strip event handlers on* (e.g., onclick=, onerror=)
        $stripped = preg_replace('/\s+on[a-zA-Z]+\s*=\s*([\'"][^\'"]*[\'"]|[^\s>]+)/i', '', $stripped) ?? $stripped;

        // 4. Process links: enforce safe protocols & noopener
        $sanitized = preg_replace_callback('/<a\b([^>]*)>/i', function ($matches) {
            $attrs = $matches[1];

            // Extract href
            if (preg_match('/href=([\'"])(.*?)\1/i', $attrs, $hrefMatch)) {
                $url = trim($hrefMatch[2]);
                $safeUrl = $this->validateUrl($url);
                if (!$safeUrl) {
                    return '<span>';
                }
                $isExternal = str_starts_with($safeUrl, 'http://') || str_starts_with($safeUrl, 'https://');
                $rel = $isExternal ? ' rel="noopener noreferrer"' : '';
                return '<a href="' . htmlspecialchars($safeUrl, ENT_QUOTES, 'UTF-8') . '"' . $rel . '>';
            }

            return '<span>';
        }, $stripped) ?? $stripped;

        return trim($sanitized);
    }

    /**
     * Clean plain text: strips <script>/<style> bodies and all tags.
     */
    public function cleanPlainText(string $text): string
    {
        $text = preg_replace('#<(script|style)\b[^>]*>(.*?)</\1>#is', '', $text) ?? $text;
        return trim(strip_tags($text));
    }

    /**
     * Validates and sanitizes a URL. Rejects javascript:, data:, vbscript:.
     */
    public function validateUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        // Reject dangerous characters, newlines, and malicious schemes
        if (preg_match('#[<>\'"\r\n\t]|\b(javascript|data|vbscript):#i', $url)) {
            return null;
        }

        // Relative path
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        // Absolute URL
        if (preg_match('#^https?://#i', $url)) {
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                return $url;
            }
            $parts = parse_url($url);
            if ($parts !== false && isset($parts['scheme'], $parts['host'])) {
                return $url;
            }
            return null;
        }

        // Mailto or Tel
        if (preg_match('#^(mailto|tel):#i', $url)) {
            return filter_var($url, FILTER_SANITIZE_URL) ?: null;
        }

        return null;
    }

    /**
     * Validates and sanitizes media ID (supports ULID, UUID, or numeric ID).
     */
    public function sanitizeMediaId(mixed $id): ?string
    {
        if (is_int($id) && $id > 0) {
            return (string) $id;
        }

        if (!is_string($id)) {
            return null;
        }

        $id = trim($id);
        if ($id === '') {
            return null;
        }

        // UUID (36 chars)
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return $id;
        }

        // ULID (26 Crockford Base32 characters) or alphanumeric ID
        if (preg_match('/^[0-9A-Za-z]{20,32}$/', $id)) {
            return $id;
        }

        // Numeric string ID
        if (ctype_digit($id) && (int) $id > 0) {
            return $id;
        }

        return null;
    }

    /**
     * Backward-compatible alias for sanitizeMediaId.
     */
    public function sanitizeUuid(mixed $id): ?string
    {
        return $this->sanitizeMediaId($id);
    }

    /**
     * Sanitizes legacy HTML (for backwards compatibility).
     */
    public function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // Allow common structural tags in legacy articles
        $allowedLegacyTags = self::ALLOWED_TAGS . '<div><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><table><thead><tbody><tr><th><td><hr><figure><figcaption><img>';
        $stripped = strip_tags($html, $allowedLegacyTags);

        // Strip dangerous event attributes
        $stripped = preg_replace('/\s+on[a-zA-Z]+\s*=\s*([\'"][^\'"]*[\'"]|[^\s>]+)/i', '', $stripped) ?? $stripped;

        // Disallow javascript: in href and src
        $stripped = preg_replace('/\b(href|src)\s*=\s*([\'"])\s*(javascript|data|vbscript):/i', '$1=$2#blocked-', $stripped) ?? $stripped;

        return $stripped;
    }
}
