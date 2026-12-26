<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\ViewModels;

use DOMDocument;
use DOMElement;

/**
 * Adds stable anchors and a table of contents to already-sanitized article HTML.
 * This only changes the rendered view; stored HTML and Editor.js blocks stay intact.
 */
final class ArticleReadingContent
{
    /** @param list<array{id: string, label: string, level: int}> $headings */
    private function __construct(
        public readonly string $html,
        public readonly array $headings,
    ) {}

    public static function fromHtml(string $html): self
    {
        if (trim($html) === '' || !class_exists(DOMDocument::class)) {
            return new self($html, []);
        }

        $previousErrors = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument('1.0', 'UTF-8');
            $loaded = $document->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="article-reading-root">'
                . $html . '</div></body></html>',
                LIBXML_NONET
            );
            $root = $document->getElementById('article-reading-root');
            if (!$loaded || !$root instanceof DOMElement) {
                return new self($html, []);
            }

            // A malformed fragment may close the wrapper early. Never drop siblings.
            for ($sibling = $root->nextSibling; $sibling !== null; $sibling = $sibling->nextSibling) {
                if ($sibling instanceof DOMElement || trim((string) $sibling->textContent) !== '') {
                    return new self($html, []);
                }
            }

            $headings = [];
            $idCounts = [];
            $nodes = [];
            foreach ($root->getElementsByTagName('*') as $element) {
                if ($element->hasAttribute('id')) {
                    $id = $element->getAttribute('id');
                    $idCounts[$id] = ($idCounts[$id] ?? 0) + 1;
                }
                if (in_array(strtolower($element->tagName), ['h2', 'h3', 'h4'], true)) {
                    $label = trim(preg_replace('/\s+/u', ' ', $element->textContent) ?? '');
                    if ($label !== '') {
                        $nodes[] = [$element, $label];
                    }
                }
            }

            if (count($nodes) < 2) {
                return new self($html, []);
            }

            $reserved = array_fill_keys(['article-reading-root', 'article-comments', 'article-reading-progress', 'article-body', 'article-toc', 'main-content'], true);
            foreach ($nodes as $index => [$element, $label]) {
                $id = $element->getAttribute('id');
                if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/D', $id)
                    || ($idCounts[$id] ?? 0) !== 1 || isset($reserved[$id])) {
                    $stem = 'article-section-' . ($index + 1);
                    $id = $stem;
                    $suffix = 1;
                    while (isset($idCounts[$id]) || isset($reserved[$id])) {
                        $id = $stem . '-' . $suffix++;
                    }
                    $element->setAttribute('id', $id);
                }
                $reserved[$id] = true;
                $headings[] = [
                    'id' => $id,
                    'label' => $label,
                    'level' => (int) substr($element->tagName, 1),
                ];
            }

            $rendered = '';
            foreach ($root->childNodes as $child) {
                $fragment = $document->saveHTML($child);
                if ($fragment === false) {
                    return new self($html, []);
                }
                $rendered .= $fragment;
            }

            return new self($rendered, $headings);
        } catch (\Throwable) {
            // A malformed legacy fragment must never prevent an article from opening.
            return new self($html, []);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }
}
