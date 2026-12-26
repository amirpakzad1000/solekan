<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use DOMDocument;
use DOMElement;
use Studiobarg\Article\Application\DTO\ArticleBodyFacts;

/** Inspect sanitized body markup only. No fetching links/images or mutating stored content. */
final class ArticleBodyInspector
{
    public function inspect(string $html, string $siteUrl, ?string $pageUrl): ArticleBodyFacts
    {
        if (trim($html) === '') {
            return new ArticleBodyFacts('', 0, 0, 0, 0, []);
        }
        if (!class_exists(DOMDocument::class)) {
            return new ArticleBodyFacts('', 0, 0, 0, 0, [], false);
        }

        $previousErrors = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument('1.0', 'UTF-8');
            if (!$doc->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>', LIBXML_NONET)) {
                return new ArticleBodyFacts('', 0, 0, 0, 0, [], false);
            }
            $body = $doc->getElementsByTagName('body')->item(0);
            if (!$body instanceof DOMElement) {
                return new ArticleBodyFacts('', 0, 0, 0, 0, [], false);
            }
            // Ignore non-visible content even when a malformed old fragment contains it.
            foreach (['script', 'style', 'template', 'noscript'] as $tag) {
                $nodes = $body->getElementsByTagName($tag);
                while ($nodes->length > 0) {
                    $node = $nodes->item(0);
                    $node?->parentNode?->removeChild($node);
                }
            }

            $parts = [];
            $this->collectText($body, $parts);
            $text = trim(preg_replace('/[\s\p{Z}]+/u', ' ', implode(' ', $parts)) ?? '');
            preg_match_all('~[\p{L}\p{N}]+(?:[\x{200C}\x{200D}’\x{27}-][\p{L}\p{N}]+)*~u', $text, $matches);
            $paths = [];
            $self = $pageUrl === null ? null : $this->pathKey($pageUrl, $siteUrl, $pageUrl);
            foreach ($body->getElementsByTagName('a') as $anchor) {
                $path = $this->pathKey($anchor->getAttribute('href'), $siteUrl, $pageUrl);
                if ($path !== null && $path !== $self) {
                    $paths[$path] = true;
                }
            }
            $withoutAlt = 0;
            foreach ($body->getElementsByTagName('img') as $image) {
                // A blank alt can intentionally describe a decorative image; flag for review only.
                if (trim($image->getAttribute('alt')) === '') {
                    $withoutAlt++;
                }
            }

            return new ArticleBodyFacts(
                $text, count($matches[0] ?? []),
                $body->getElementsByTagName('h2')->length + $body->getElementsByTagName('h3')->length + $body->getElementsByTagName('h4')->length,
                $body->getElementsByTagName('h1')->length, $withoutAlt, array_keys($paths),
            );
        } catch (\Throwable) {
            return new ArticleBodyFacts('', 0, 0, 0, 0, [], false);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private function collectText(\DOMNode $node, array &$parts): void
    {
        if ($node instanceof \DOMText) {
            $parts[] = $node->nodeValue;
            return;
        }

        foreach ($node->childNodes as $child) {
            $this->collectText($child, $parts);
        }
    }

    /** Normalize same-site links, ignoring tracking query strings/fragments; never accept foreign hosts. */
    public function pathKey(string $href, string $siteUrl, ?string $pageUrl = null): ?string
    {
        $href = trim($href);
        if ($href === '' || $href[0] === '#' || $href[0] === '?' || preg_match('/[\x00-\x20\\\\]/u', $href)) {
            return null;
        }
        $site = parse_url($siteUrl);
        if (!is_array($site) || empty($site['host']) || !in_array(strtolower($site['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }
        if (str_starts_with($href, '//')) {
            $href = $site['scheme'] . ':' . $href;
        }
        $parts = parse_url($href);
        if (!is_array($parts)) {
            return null;
        }
        if (isset($parts['scheme']) || isset($parts['host'])) {
            if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
                || strtolower($parts['host'] ?? '') !== strtolower($site['host'])
                || $this->nonDefaultPort($parts) !== $this->nonDefaultPort($site)
                || isset($parts['user']) || isset($parts['pass'])) {
                return null;
            }
        }
        $path = (string) ($parts['path'] ?? (isset($parts['host']) ? '/' : ''));
        if ($path === '') {
            return null;
        }
        if (!str_starts_with($path, '/')) {
            // Path-relative links need the actual page base. Do not guess for unsluggable drafts.
            if (!$pageUrl) {
                return null;
            }
            $basePath = (string) parse_url($pageUrl, PHP_URL_PATH);
            $path = substr($basePath, 0, (int) strrpos($basePath, '/') + 1) . $path;
        }
        $segments = [];
        foreach (explode('/', rawurldecode($path)) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return '/' . implode('/', $segments);
    }

    private function nonDefaultPort(array $parts): ?int
    {
        $port = $parts['port'] ?? null;
        $default = strtolower($parts['scheme'] ?? '') === 'https' ? 443 : 80;
        return $port === $default ? null : $port;
    }

    public function containsPhrase(string $text, string $phrase): bool
    {
        $normalize = static function (string $value): string {
            $value = mb_strtolower(strtr($value, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', '‌' => ' ']), 'UTF-8');
            return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '');
        };
        $phrase = $normalize($phrase);
        return mb_strlen($phrase) >= 3 && str_contains(' ' . $normalize($text) . ' ', ' ' . $phrase . ' ');
    }
}
