<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Services;

use Illuminate\Support\Facades\Storage;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * ServiceContentRenderer
 *
 * Renders Editor.js JSON blocks (or legacy HTML) for Service descriptions into responsive HTML
 * with WebP <picture> markup resolved through Studiobarg\Media.
 */
final class ServiceContentRenderer
{
    public function __construct(
        private readonly ServiceEditorJsSanitizer $sanitizer,
        private readonly ?PublicMediaUrlResolverInterface $mediaResolver = null
    ) {}

    /**
     * Render service description from Editor.js JSON or legacy HTML.
     */
    public function render(mixed $description, ?string $locale = null): string
    {
        $editorJsData = $this->normalizeDelta($description);

        if ($editorJsData !== null && !empty($editorJsData['blocks'])) {
            $clean = $this->sanitizer->sanitize($editorJsData);
            if (!empty($clean['blocks'])) {
                return $this->renderBlocks($clean['blocks'], $locale);
            }
        }

        if (is_string($description) && trim($description) !== '') {
            return $this->sanitizer->sanitizeHtml($description);
        }

        return '';
    }

    /**
     * Render sanitized Editor.js blocks into HTML.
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
                'delimiter' => '<hr class="article-delimiter">',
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
            mediaId: $mediaId ? (string) $mediaId : null,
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
                mediaId: $mediaId ? (string) $mediaId : null,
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
                mediaId: $mediaId ? (string) $mediaId : null,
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

    private function renderMediaImageComponent(?string $mediaId, ?string $src, string $alt = '', string $class = ''): string
    {
        $resolved = $this->resolveMediaUrls($mediaId, $src, $alt, 'public');

        $webpUrl = $resolved['webpUrl'];
        $fallbackUrl = $resolved['fallbackUrl'];
        $resolvedAlt = htmlspecialchars($resolved['alt'], ENT_QUOTES, 'UTF-8');
        $safeClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
        $safeFallback = htmlspecialchars($fallbackUrl, ENT_QUOTES, 'UTF-8');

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
     * Resolve WebP and fallback URLs for a media ID or raw src using Studiobarg\Media.
     *
     * @return array{webpUrl: ?string, fallbackUrl: string, alt: string}
     */
    private function resolveMediaUrls(?string $mediaId, ?string $rawSrc = null, string $alt = '', string $conversion = 'public'): array
    {
        $webpUrl = null;
        $fallbackUrl = null;
        $resolvedAlt = $alt;
        $placeholder = (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');

        if (!empty($mediaId) && class_exists(MediaModel::class)) {
            try {
                $model = MediaModel::find($mediaId);
                if ($model) {
                    $resolver = $this->mediaResolver ?? (app()->bound(PublicMediaUrlResolverInterface::class)
                        ? app(PublicMediaUrlResolverInterface::class)
                        : null);

                    if ($resolver !== null) {
                        try {
                            $resolved = $resolver->resolve($model, $conversion);
                            if ($resolved !== '' && $resolved !== $placeholder) {
                                if (str_ends_with(strtolower($resolved), '.webp')) {
                                    $webpUrl = $resolved;
                                } else {
                                    $fallbackUrl = $resolved;
                                }
                            }
                        } catch (\Throwable) {}
                    }

                    if ($webpUrl === null && method_exists($model, 'getWebpUrl')) {
                        $candidate = $model->getWebpUrl($conversion) ?: $model->getWebpUrl();
                        if ($candidate !== '') {
                            $webpUrl = $candidate;
                        }
                    }

                    if ($fallbackUrl === null && method_exists($model, 'getUrl')) {
                        try {
                            $fallbackUrl = $conversion !== '' && $model->hasGeneratedConversion($conversion)
                                ? $model->getUrl($conversion)
                                : $model->getUrl();
                        } catch (\Throwable) {
                            $fallbackUrl = $model->getUrl();
                        }
                    }

                    if ($resolvedAlt === '') {
                        $resolvedAlt = (string) ($model->alt ?? $model->name ?? '');
                    }
                }
            } catch (\Throwable) {}
        }

        if (!$fallbackUrl && $rawSrc) {
            $fallbackUrl = $rawSrc;
            if (str_ends_with(strtolower($rawSrc), '.webp')) {
                $webpUrl = $rawSrc;
            } else {
                $webpCandidate = (string) preg_replace('/\.(jpe?g|png|jfif|bmp)$/i', '.webp', $rawSrc);
                if ($webpCandidate !== $rawSrc) {
                    $disk = Storage::disk('public');
                    $relativeCandidate = str_replace(url('/storage') . '/', '', $webpCandidate);
                    $relativeCandidate = ltrim(str_replace('/storage/', '', $relativeCandidate), '/');
                    if ($disk->exists($relativeCandidate)) {
                        $webpUrl = $webpCandidate;
                    }
                }
            }
        }

        return [
            'webpUrl'     => $webpUrl,
            'fallbackUrl' => $fallbackUrl ?: $placeholder,
            'alt'         => $resolvedAlt,
        ];
    }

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
