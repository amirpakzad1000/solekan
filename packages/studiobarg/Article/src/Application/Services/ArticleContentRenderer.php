<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Studiobarg\Article\Domain\Contracts\ArticleMediaResolverInterface;

/**
 * ArticleContentRenderer
 *
 * Renders sanitized Editor.js blocks into responsive semantic Blade/HTML markup,
 * utilizing <x-media-image> for WebP conversions and lazy loading.
 * Provides seamless backwards compatibility for legacy Quill HTML articles.
 */
final class ArticleContentRenderer
{
    public function __construct(
        private readonly EditorJsSanitizer $sanitizer,
        private readonly ?ArticleMediaResolverInterface $mediaResolver = null
    ) {}

    private function getMediaResolver(): ArticleMediaResolverInterface
    {
        return $this->mediaResolver ?? app(ArticleMediaResolverInterface::class);
    }

    /**
     * Render article body from Editor.js Delta or legacy HTML.
     */
    public function render(?string $bodyHtml, mixed $bodyDelta = null, ?string $locale = null): string
    {
        // 1. Try rendering from Editor.js Delta if present
        $editorJsData = $this->normalizeDelta($bodyDelta);

        if ($editorJsData !== null && !empty($editorJsData['blocks'])) {
            $clean = $this->sanitizer->sanitize($editorJsData);
            if (!empty($clean['blocks'])) {
                return $this->renderBlocks($clean['blocks'], $locale);
            }
        }

        // 2. Backward compatibility fallback: render legacy HTML
        if ($bodyHtml !== null && trim($bodyHtml) !== '') {
            return $this->sanitizer->sanitizeHtml($bodyHtml);
        }

        return '';
    }

    /**
     * Renders an array of sanitized Editor.js blocks into HTML.
     *
     * @param array<int, array> $blocks
     */
    public function renderBlocks(array $blocks, ?string $locale = null): string
    {
        $html = [];

        foreach ($blocks as $block) {
            $type = $block['type'] ?? '';
            $data = $block['data'] ?? [];
            $tunes = $block['tunes'] ?? [];

            $rendered = match ($type) {
                'header'    => $this->renderHeader($data, $tunes),
                'paragraph' => $this->renderParagraph($data, $tunes),
                'list'      => $this->renderList($data, $tunes),
                'quote'     => $this->renderQuote($data, $tunes),
                'delimiter' => $this->renderDelimiter(),
                'table'     => $this->renderTable($data),
                'image'     => $this->renderImage($data, $tunes),
                'twoCol'    => $this->renderTwoCol($data, $tunes),
                'gallery'   => $this->renderGallery($data),
                default     => '',
            };

            if ($rendered !== '') {
                $html[] = $rendered;
            }
        }

        return implode("\n", $html);
    }

    private function renderHeader(array $data, array $tunes): string
    {
        $level = (int) ($data['level'] ?? 2);
        if ($level < 1 || $level > 6) {
            $level = 2;
        }

        $text = $data['text'] ?? '';
        $attrs = $this->buildTuneAttributes($tunes);

        return sprintf('<h%d%s>%s</h%d>', $level, $attrs, $text, $level);
    }

    private function renderParagraph(array $data, array $tunes): string
    {
        $text = $data['text'] ?? '';
        if (trim($text) === '') {
            return '';
        }

        $attrs = $this->buildTuneAttributes($tunes);
        return sprintf('<p%s>%s</p>', $attrs, $text);
    }

    private function renderList(array $data, array $tunes): string
    {
        $tag = ($data['style'] ?? '') === 'ordered' ? 'ol' : 'ul';
        $items = $data['items'] ?? [];
        if (empty($items)) {
            return '';
        }

        $itemsHtml = '';
        foreach ($items as $item) {
            $content = is_array($item) ? ($item['content'] ?? '') : (string) $item;
            $itemsHtml .= '<li>' . $content . '</li>';
        }

        $attrs = $this->buildTuneAttributes($tunes);
        return sprintf('<%s%s>%s</%s>', $tag, $attrs, $itemsHtml, $tag);
    }

    private function renderQuote(array $data, array $tunes): string
    {
        $text = $data['text'] ?? '';
        $caption = !empty($data['caption']) ? '<cite>' . htmlspecialchars($data['caption'], ENT_QUOTES, 'UTF-8') . '</cite>' : '';

        $attrs = $this->buildTuneAttributes($tunes);
        return sprintf('<blockquote%s><p>%s</p>%s</blockquote>', $attrs, $text, $caption);
    }

    private function renderDelimiter(): string
    {
        return '<hr class="article-delimiter">';
    }

    private function renderTable(array $data): string
    {
        $content = $data['content'] ?? [];
        if (empty($content)) {
            return '';
        }

        $withHeadings = (bool) ($data['withHeadings'] ?? false);
        $rowsHtml = '';

        foreach ($content as $rIdx => $row) {
            $isHead = $withHeadings && $rIdx === 0;
            $cellTag = $isHead ? 'th' : 'td';
            $cellsHtml = '';

            foreach ($row as $cell) {
                $cellsHtml .= sprintf('<%s>%s</%s>', $cellTag, (string) $cell, $cellTag);
            }

            $rowsHtml .= '<tr>' . $cellsHtml . '</tr>';
        }

        return sprintf('<div class="table-responsive"><table class="table table-bordered article-table">%s</table></div>', $rowsHtml);
    }

    private function renderImage(array $data, array $tunes): string
    {
        $url = $data['url'] ?? ($data['file']['url'] ?? '');
        $mediaId = $data['mediaId'] ?? ($data['file']['id'] ?? null);
        $alt = $data['alt'] ?? ($data['caption'] ?? '');
        $caption = $data['caption'] ?? '';

        if (!$url && !$mediaId) {
            return '';
        }

        $imgHtml = $this->renderMediaImageComponent(
            mediaId: $mediaId,
            src: $url,
            alt: $alt,
            class: 'article-image'
        );

        $captionHtml = $caption ? '<figcaption class="article-image-caption">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>' : '';
        $attrs = $this->buildTuneAttributes($tunes);

        return sprintf(
            '<figure class="article-image-figure"%s>%s%s</figure>',
            $attrs,
            $imgHtml,
            $captionHtml
        );
    }

    private function renderTwoCol(array $data, array $tunes = []): string
    {
        $url = $data['url'] ?? '';
        $mediaId = $data['mediaId'] ?? null;
        $alt = $data['alt'] ?? '';
        $caption = $data['caption'] ?? '';
        $layout = ($data['layout'] ?? '') === 'image-right' ? 'article-two-col--right' : 'article-two-col--left';
        $mediaWidth = $data['mediaWidth'] ?? '40%';
        $text = $data['text'] ?? '';

        $mediaHtml = '';
        if ($url || $mediaId) {
            $img = $this->renderMediaImageComponent(
                mediaId: $mediaId,
                src: $url,
                alt: $alt,
                class: 'article-two-col__img'
            );
            $captionHtml = $caption ? '<figcaption class="article-two-col__caption">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>' : '';
            $mediaHtml = sprintf('<div class="article-two-col__media"><figure>%s%s</figure></div>', $img, $captionHtml);
        }

        $attrs = $this->buildTuneAttributes($tunes, [
            '--two-col-media-width: ' . htmlspecialchars($mediaWidth, ENT_QUOTES, 'UTF-8'),
        ]);

        return sprintf(
            '<div class="article-two-col %s"%s>%s<div class="article-two-col__text">%s</div></div>',
            $layout,
            $attrs,
            $mediaHtml,
            $text
        );
    }

    private function renderGallery(array $data): string
    {
        $columns = (int) ($data['columns'] ?? 3);
        if ($columns < 2 || $columns > 4) {
            $columns = 3;
        }

        $items = $data['items'] ?? [];
        if (empty($items)) {
            return '';
        }

        $itemsHtml = '';
        foreach ($items as $item) {
            $url = $item['url'] ?? '';
            $mediaId = $item['mediaId'] ?? null;
            $alt = $item['alt'] ?? '';
            $caption = $item['caption'] ?? '';

            $img = $this->renderMediaImageComponent(
                mediaId: $mediaId,
                src: $url,
                alt: $alt,
                class: 'article-gallery__img'
            );

            $captionHtml = $caption ? '<div class="article-gallery__caption">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</div>' : '';

            $itemsHtml .= sprintf(
                '<div class="article-gallery__item">%s%s</div>',
                $img,
                $captionHtml
            );
        }

        return sprintf(
            '<div class="article-gallery article-gallery--cols-%d" style="--gallery-columns: %d;">%s</div>',
            $columns,
            $columns,
            $itemsHtml
        );
    }

    /**
     * Renders image using Media module — pure PHP path to avoid Blade section-stack
     * corruption that occurs when calling View::make()->render() inside a parent template.
     */
    private function renderMediaImageComponent(?string $mediaId, ?string $src, string $alt = '', string $class = ''): string
    {
        $resolved = $this->getMediaResolver()->resolveMediaUrls(
            mediaId: $mediaId,
            rawSrc: $src,
            alt: $alt,
            conversion: 'public'
        );

        $webpUrl     = $resolved['webpUrl'];
        $fallbackUrl = $resolved['fallbackUrl'];
        $resolvedAlt = htmlspecialchars($resolved['alt'], ENT_QUOTES, 'UTF-8');
        $safeClass   = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
        $safeFallback = htmlspecialchars($fallbackUrl, ENT_QUOTES, 'UTF-8');

        // Render <picture> with WebP <source> when we have a distinct verified .webp URL
        if ($webpUrl && $webpUrl !== $fallbackUrl) {
            $safeWebp = htmlspecialchars($webpUrl, ENT_QUOTES, 'UTF-8');
            return sprintf(
                '<picture class="media-picture"><source srcset="%s" type="image/webp"><img src="%s" alt="%s" class="%s" loading="lazy" decoding="async"></picture>',
                $safeWebp,
                $safeFallback,
                $resolvedAlt,
                $safeClass
            );
        }

        return sprintf(
            '<img src="%s" alt="%s" class="%s" loading="lazy" decoding="async">',
            $safeFallback,
            $resolvedAlt,
            $safeClass
        );
    }

    /**
     * Build tune attributes (dir and merged inline styles).
     */
    private function buildTuneAttributes(array $tunes, array $baseStyles = []): string
    {
        $tune = $tunes['alignmentTune'] ?? null;
        $styles = $baseStyles;
        $attrs = [];

        if (is_array($tune)) {
            $align = $tune['alignment'] ?? null;
            $dir = $tune['direction'] ?? null;

            if ($dir && in_array($dir, ['rtl', 'ltr'], true)) {
                $attrs[] = 'dir="' . $dir . '"';
            }

            if ($align && in_array($align, ['right', 'center', 'left', 'justify'], true)) {
                $styles[] = 'text-align: ' . $align;
            }
        }

        if (!empty($styles)) {
            $attrs[] = 'style="' . implode('; ', $styles) . ';"';
        }

        return !empty($attrs) ? ' ' . implode(' ', $attrs) : '';
    }

    /**
     * Normalize bodyDelta to array or null.
     */
    private function normalizeDelta(mixed $delta): ?array
    {
        if ($delta === null || $delta === '') {
            return null;
        }

        if (is_array($delta)) {
            return isset($delta['blocks']) ? $delta : null;
        }

        if (is_string($delta)) {
            $decoded = json_decode($delta, true);
            if (is_array($decoded) && isset($decoded['blocks'])) {
                return $decoded;
            }
        }

        return null;
    }
}
