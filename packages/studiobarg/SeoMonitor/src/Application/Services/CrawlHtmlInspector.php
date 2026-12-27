<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use DOMDocument;
use DOMElement;
use Studiobarg\SeoMonitor\Application\DTOs\CrawlResponse;

/** Server-rendered HTML only: no script execution, resource loads, or stored HTML. */
final class CrawlHtmlInspector
{
    public function __construct(private readonly CrawlUrlPolicy $urls) {}

    public function inspect(string $url, CrawlResponse $response): array
    {
        $robots = $this->headerRobots($response->values('x-robots-tag'));
        $canonicals = [];
        foreach ($response->values('link') as $header) {
            // HTTP Link canonical entries, including quoted rel values.
            preg_match_all('~<([^>]+)>([^<]*)~', $header, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (preg_match('~(?:^|;)\s*rel\s*=\s*(?:"([^"]+)"|([^;,\s]+))~i', $match[2], $rel)
                    && $this->hasToken($rel[1] !== '' ? $rel[1] : ($rel[2] ?? ''), 'canonical')) {
                    $canonicals[] = [$match[1], $url];
                }
            }
        }

        $links = [];
        $title = null;
        $titleHash = null;
        $analyzed = false;
        $limited = false;
        if ($response->error === null && $response->status === 200 && $response->isHtml() && $response->body !== ''
            && class_exists(DOMDocument::class)) {
            $previous = libxml_use_internal_errors(true);
            try {
                $doc = new DOMDocument('1.0', 'UTF-8');
                if ($doc->loadHTML('<?xml encoding="UTF-8">' . $response->body, LIBXML_NONET)) {
                    $head = $doc->getElementsByTagName('head')->item(0);
                    $body = $doc->getElementsByTagName('body')->item(0);
                    $base = $url;
                    $titleNode = $head instanceof DOMElement ? $head->getElementsByTagName('title')->item(0) : null;
                    $fullTitle = preg_replace('/\s+/u', ' ', $titleNode?->textContent ?? '');
                    if ($fullTitle !== null) {
                        $fullTitle = trim($fullTitle);
                        $titleHash = hash('sha256', $fullTitle);
                        $title = mb_substr($fullTitle, 0, 300);
                    }
                    if ($head instanceof DOMElement) {
                        $baseTag = $head->getElementsByTagName('base')->item(0);
                        if ($baseTag instanceof DOMElement && $baseTag->hasAttribute('href')) {
                            $base = $this->urls->normalize($baseTag->getAttribute('href'), $url);
                        }
                        foreach ($head->getElementsByTagName('meta') as $meta) {
                            if (in_array(strtolower(trim($meta->getAttribute('name'))), ['robots', 'googlebot'], true)) {
                                $robots = [...$robots, ...$this->directives($meta->getAttribute('content'))];
                            }
                        }
                        foreach ($head->getElementsByTagName('link') as $link) {
                            if ($this->hasToken($link->getAttribute('rel'), 'canonical')) {
                                $canonicals[] = [$link->getAttribute('href'), $base];
                            }
                        }
                    }
                    if ($body instanceof DOMElement) {
                        foreach (['script', 'style', 'template', 'noscript'] as $tag) {
                            $nodes = $body->getElementsByTagName($tag);
                            while ($nodes->length > 0) {
                                $node = $nodes->item(0);
                                $node?->parentNode?->removeChild($node);
                            }
                        }
                        $analyzed = true;
                        if ($base === null) {
                            $limited = true; // An unsupported base changes relative URL interpretation.
                        } else {
                            $seen = 0;
                            foreach ($body->getElementsByTagName('a') as $anchor) {
                                if (++$seen > 250) {
                                    $limited = true;
                                    break;
                                }
                                $href = trim($anchor->getAttribute('href'));
                                if ($href === '' || $href[0] === '#' || $href[0] === '?') {
                                    continue;
                                }
                                $destination = $this->urls->page($href, $base);
                                if ($destination !== null && $destination !== $url) {
                                    $links[$destination] = true;
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable) {
                $analyzed = false;
                $limited = true;
                $links = [];
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }

        $valid = [];
        $invalid = false;
        foreach ($canonicals as [$href, $base]) {
            $canonical = $base === null || str_contains($href, '#') ? null : $this->urls->normalize($href, $base);
            if ($canonical === null || str_ends_with($canonical, '/robots.txt')) {
                $invalid = true;
            } else {
                $valid[$canonical] = true;
            }
        }
        $canonicalState = match (true) {
            $canonicals === [] => 'missing',
            count($valid) > 1 || ($valid !== [] && $invalid) => 'ambiguous',
            $invalid => 'outside_or_invalid',
            isset($valid[$url]) => 'self',
            default => 'different',
        };

        return [
            'analyzed' => $analyzed, 'link_limited' => $limited, 'links' => array_keys($links),
            'title' => $analyzed ? $title : null, 'title_hash' => $analyzed ? $titleHash : null,
            'canonical_state' => $canonicalState, 'canonical_urls' => array_slice(array_keys($valid), 0, 5),
            'noindex' => in_array('noindex', $robots, true) || in_array('none', $robots, true),
            'nofollow' => in_array('nofollow', $robots, true) || in_array('none', $robots, true),
        ];
    }

    private function hasToken(string $value, string $token): bool
    {
        return in_array($token, preg_split('/\s+/', strtolower(trim($value))) ?: [], true);
    }

    private function directives(string $value): array
    {
        return preg_split('/[\s,]+/', strtolower(trim($value)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function headerRobots(array $headers): array
    {
        $directives = [];
        foreach ($headers as $header) {
            $applies = true;
            foreach (explode(',', $header) as $part) {
                $part = trim($part);
                if (preg_match('/^([a-z0-9_-]+)\s*:\s*(.*)$/i', $part, $match)) {
                    $key = strtolower($match[1]);
                    if (in_array($key, ['max-snippet', 'max-image-preview', 'max-video-preview', 'unavailable_after'], true)) {
                        continue; // Parameterized directives are not user-agent prefixes.
                    }
                    $applies = $key === 'googlebot';
                    $part = $match[2];
                }
                if ($applies) {
                    array_push($directives, ...$this->directives($part));
                }
            }
        }
        return $directives;
    }
}
