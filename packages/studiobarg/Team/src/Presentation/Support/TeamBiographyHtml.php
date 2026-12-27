<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\HtmlString;

/** Render the existing biography formatting, allowing only tags without attributes. */
final class TeamBiographyHtml
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h3', 'h4'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math'];

    public static function render(?string $html): HtmlString
    {
        if ($html === null || trim($html) === '') {
            return new HtmlString('');
        }

        if (class_exists(DOMDocument::class)) {
            $document = new DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            try {
                if ($document->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NONET)) {
                    $body = $document->getElementsByTagName('body')->item(0);
                    if ($body !== null) {
                        return new HtmlString(trim(self::children($body)));
                    }
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }

        // Safe, plain-text fallback if DOM is unavailable or parsing fails.
        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        return new HtmlString(nl2br(self::escape(html_entity_decode(trim(strip_tags($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    }

    private static function children(DOMNode $parent): string
    {
        $html = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $html .= self::escape($node->nodeValue ?? '');
            } elseif ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);
                if (in_array($tag, self::DROP, true)) {
                    continue;
                }
                $html .= match (true) {
                    $tag === 'br' => '<br>',
                    in_array($tag, self::TAGS, true) => '<' . $tag . '>' . self::children($node) . '</' . $tag . '>',
                    default => self::children($node),
                };
            }
        }
        return $html;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
