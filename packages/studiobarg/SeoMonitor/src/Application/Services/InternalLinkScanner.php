<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\ContextualLinkPage;
use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;

/** Bounded contextual graph. No HTTP, AI guessing, or content writes. */
final class InternalLinkScanner
{
    public function __construct(
        private readonly ContextualLinkSourceInterface $source,
        private readonly InternalLinkReportStore $store,
    ) {}

    public function scan(): array
    {
        $this->store->assertReady();
        $inventory = $this->source->inventory($this->store->sampleSize());
        $warnings = $inventory['warnings'];
        $grouped = [];
        foreach ($inventory['pages'] as $page) {
            $grouped[$page->path][$page->key()] = $page;
        }

        $pages = [];
        foreach ($grouped as $path => $group) {
            if (count($group) !== 1) {
                $warnings[] = 'ambiguous_url';
                continue;
            }
            $pages[$path] = reset($group);
        }
        ksort($pages);
        $incoming = array_fill_keys(array_keys($pages), []);
        $outgoing = $unknown = [];
        $analyzed = 0;
        foreach ($pages as $path => $page) {
            if ($page->paths === null) {
                continue;
            }
            $analyzed++;
            $outgoing[$path] = [];
            foreach (array_unique($page->paths) as $destination) {
                if ($destination === $path) {
                    continue;
                }
                if (isset($pages[$destination])) {
                    $incoming[$destination][$path] = true;
                    $outgoing[$path][$destination] = true;
                } else {
                    $unknown[$destination][$path] = true;
                }
            }
        }

        $rows = [];
        foreach ($pages as $path => $page) {
            $rows[] = [
                ...$this->summary($page),
                'incoming' => count($incoming[$path]), 'outgoing' => $page->paths === null ? null : count($outgoing[$path]),
                'incoming_from' => array_slice(array_keys($incoming[$path]), 0, 5),
                'outgoing_to' => array_slice(array_keys($outgoing[$path] ?? []), 0, 5),
            ];
        }

        $suggestions = [];
        $tags = $inventory['tags'];
        $phrases = [];
        foreach ($pages as $path => $page) {
            $phrase = $this->normalize($page->title);
            // A whole, meaningful multi-word title in the source is stronger than shared generic words.
            if (str_contains($phrase, ' ')) {
                if (mb_strlen($phrase) >= 6 && mb_strlen($phrase) <= 120) {
                    $phrases[$path] = $phrase;
                }
            }
        }
        foreach ($pages as $path => $source) {
            if ($source->paths === null || $source->text === '') {
                continue;
            }
            $text = ' ' . $this->normalize($source->text) . ' ';
            $candidates = [];
            foreach ($pages as $destination => $target) {
                if ($path === $destination || $source->locale !== $target->locale || isset($outgoing[$path][$destination])) {
                    continue;
                }
                $phraseMatch = isset($phrases[$destination]) && str_contains($text, ' ' . $phrases[$destination] . ' ');
                $sharedTags = count(array_unique(array_intersect($tags[$source->key()] ?? [], $tags[$target->key()] ?? [])));
                if (!$phraseMatch && $sharedTags === 0) {
                    continue;
                }
                $priority = ($phraseMatch ? 50 : 35) + ($target->context === 'service' ? 15 : 0)
                    + ($incoming[$destination] === [] ? 10 : 0) + min(5, $sharedTags * 2);
                $candidates[] = [
                    'source' => $this->summary($source), 'target' => $this->summary($target),
                    'anchor' => $target->title, 'incoming' => count($incoming[$destination]), 'priority' => $priority,
                    'title_mentioned' => $phraseMatch, 'shared_tags' => $sharedTags,
                ];
            }
            usort($candidates, $this->compareSuggestions(...));
            array_push($suggestions, ...array_slice($candidates, 0, 3));
        }
        usort($suggestions, $this->compareSuggestions(...));

        // This is a local slug/public-state check, not a crawler. Unmatched non-article
        // links may be aliases, menus, filters or unsampled URLs; do not call them broken.
        $checks = [];
        $checked = 0;
        try {
            ksort($unknown);
            foreach ($this->source->inspectArticlePaths(array_keys($unknown)) as $result) {
                $path = $result['path'];
                if (!isset($unknown[$path]) || $result['state'] === 'unchecked') {
                    continue;
                }
                $checked++;
                if (!in_array($result['state'], ['unresolved', 'not_public'], true)) {
                    continue;
                }
                foreach (array_slice(array_keys($unknown[$path]), 0, 5) as $sourcePath) {
                    $checks[] = ['source' => $this->summary($pages[$sourcePath]), 'path' => $path, 'state' => $result['state']];
                }
            }
        } catch (\Throwable $exception) {
            report($exception);
            $warnings[] = 'article_link_check_unavailable';
        }

        $report = [
            'coverage' => $inventory['coverage'], 'warnings' => array_values(array_unique($warnings)),
            'analyzed' => $analyzed, 'target_count' => count($pages), 'unmatched_count' => count($unknown),
            'checked_article_paths' => $checked, 'suggestion_count' => count($suggestions), 'review_count' => count($checks),
            'pages' => $rows, 'suggestions' => array_slice($suggestions, 0, 100), 'reviews' => array_slice($checks, 0, 100),
        ];
        $this->store->save($report);

        return $report;
    }

    private function summary(ContextualLinkPage $page): array
    {
        return ['key' => $page->key(), 'context' => $page->context, 'locale' => $page->locale,
            'title' => $page->title, 'url' => $page->url, 'path' => $page->path];
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower(strtr($text, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', '‌' => ' ']), 'UTF-8');
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }

    private function compareSuggestions(array $a, array $b): int
    {
        return ($b['priority'] <=> $a['priority']) ?: strcmp($a['source']['path'] . ' ' . $a['target']['path'], $b['source']['path'] . ' ' . $b['target']['path']);
    }
}
