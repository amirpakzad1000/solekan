<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use SplQueue;
use Studiobarg\SeoMonitor\Application\DTOs\CrawlResponse;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlSeedSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlTransportInterface;

/** Bounded, anonymous same-origin HTTP audit. Never dispatches an application route or submits a form. */
final class TechnicalCrawler
{
    private const REDIRECTS = [301, 302, 303, 307, 308];
    private const HOPS = 5;

    public function __construct(
        private readonly CrawlUrlPolicy $urls,
        private readonly CrawlSeedSourceInterface $seeds,
        private readonly CrawlTransportInterface $transport,
        private readonly CrawlHtmlInspector $html,
        private readonly CrawlReportStore $store,
    ) {}

    public function scan(): array
    {
        $this->store->assertReady();
        $token = $this->store->claim();
        try {
            return $this->run($token);
        } finally {
            try {
                $this->store->release($token);
            } catch (\Throwable $exception) {
                report($exception); // A crashed/failed release expires automatically.
            }
        }
    }

    private function run(string $token): array
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException('Enable the PHP DOM extension before crawling.');
        }
        $this->urls->origin();
        $seed = $this->seeds->seeds();
        $roots = $this->eligible($seed['roots']);
        $expected = $this->eligible($seed['expected']);
        if ($roots === [] && $expected === []) {
            throw new \RuntimeException('No eligible public routes to crawl.');
        }
        $this->transport->initialize();

        $limit = $this->store->requestLimit();
        $deadline = hrtime(true) + $this->store->seconds() * 1_000_000_000;
        $requests = 0;
        $records = [];
        $warnings = $seed['warnings'];
        $stop = 'queue_exhausted';
        $fetch = function (string $url) use (&$requests, $limit, $deadline, &$stop): ?CrawlResponse {
            if ($requests >= $limit) {
                $stop = 'request_limit';
                return null;
            }
            if ($requests > 0) {
                $remaining = $deadline - hrtime(true);
                if ($remaining <= $this->store->delayMs() * 1_000_000) {
                    $stop = 'time_limit';
                    return null;
                }
                usleep($this->store->delayMs() * 1000);
            }
            $remainingMs = (int) floor(($deadline - hrtime(true)) / 1_000_000);
            if ($remainingMs < 1) {
                $stop = 'time_limit';
                return null;
            }
            $requests++;
            return $this->transport->fetch($url, $remainingMs);
        };

        // Status observation only: the audit does not pretend to implement Google's robots.txt parser.
        // This fixed owner diagnostic does not follow redirects for robots.txt.
        $robots = $fetch($this->urls->origin() . '/robots.txt');
        if (!$robots || in_array($robots->status, [429, 503], true)) {
            throw new \RuntimeException('robots.txt returned a server backoff response or no time remained; previous report preserved.');
        }

        $frontier = new SplQueue();
        $inventory = new SplQueue();
        $urgent = new SplQueue();
        $queued = [];
        foreach ($roots as $url) {
            $frontier->enqueue([$url, 0]);
            $queued[$url] = true;
        }
        foreach ($expected as $url) {
            $inventory->enqueue([$url, 0]);
        }
        $rootSet = array_fill_keys($roots, true);
        $expectedSet = array_fill_keys($expected, true);
        $serverErrors = 0;

        while (true) {
            // Reserve every third ordinary request for inventory; urgent redirects take precedence.
            $next = $this->take($urgent, $records);
            if ($next === null && $requests % 3 === 0) {
                $next = $this->take($inventory, $records);
            }
            $next ??= $this->take($frontier, $records) ?? $this->take($inventory, $records);
            if ($next === null) {
                break;
            }
            [$url, $depth] = $next;
            $response = $fetch($url);
            if ($response === null) {
                break;
            }
            $row = [
                'url' => $url, 'status' => $response->status, 'error' => $response->error,
                'root' => isset($rootSet[$url]), 'expected' => isset($expectedSet[$url]),
                'analyzed' => false, 'link_limited' => false, 'links' => [],
                'title' => null, 'title_hash' => null,
                'canonical_state' => null, 'canonical_urls' => [], 'noindex' => null, 'nofollow' => null,
                'redirect_to' => null, 'redirect_problem' => null,
            ];

            if ($response->error === null && in_array($response->status, self::REDIRECTS, true)) {
                $locations = $response->values('location');
                if (count($locations) !== 1 || trim($locations[0]) === '') {
                    $row['redirect_problem'] = 'missing_or_multiple_location';
                } else {
                    $destination = $this->urls->page($locations[0], $url);
                    if ($destination === null) {
                        $row['redirect_problem'] = 'outside_scope';
                    } else {
                        $row['redirect_to'] = $destination;
                        if ($depth < self::HOPS && $destination !== $url && !isset($records[$destination])) {
                            $urgent->enqueue([$destination, $depth + 1]);
                        }
                    }
                }
            } elseif ($response->error === null && $response->status === 200) {
                $facts = $this->html->inspect($url, $response);
                $row = [...$row, ...$facts];
                if (!$row['analyzed']) {
                    $row['canonical_state'] = null; // No complete HTML observation.
                }
                foreach ($row['links'] as $destination) {
                    if (!isset($queued[$destination]) && !isset($records[$destination])) {
                        if (count($queued) >= $limit * 4) {
                            $warnings[] = 'frontier_limited';
                            break;
                        }
                        $queued[$destination] = true;
                        $frontier->enqueue([$destination, 0]);
                    }
                }
            }
            $records[$url] = $row;

            if ($response->status >= 500 && $response->status <= 599) {
                $serverErrors++;
            } else {
                $serverErrors = 0;
            }
            if (in_array($response->status, [429, 503], true) || $serverErrors >= 3) {
                $stop = 'server_backoff';
                break;
            }
        }

        // Failed setup/all transport failures must not erase a meaningful prior observation.
        $received = count(array_filter($records, fn ($row) => $row['error'] === null && $row['status'] !== null));
        if ($received === 0) {
            throw new \RuntimeException('No complete page HTTP responses received; previous report preserved.');
        }
        $incoming = array_fill_keys(array_keys($records), []);
        $viaRedirect = $incoming;
        $redirects = [];
        $rootLandings = [];
        foreach ($records as $url => $row) {
            $redirects[$url] = $this->redirect($url, $records);
            [$state, $chain, $finalStatus] = $redirects[$url];
            if ($row['root'] && in_array($state, ['single', 'chain'], true) && $finalStatus >= 200 && $finalStatus < 300) {
                $rootLandings[end($chain)] = true;
            }
        }
        foreach ($records as $source => $row) {
            foreach ($row['links'] as $destination) {
                if (!isset($records[$destination])) {
                    continue;
                }
                $incoming[$destination][$source] = true;
                [$state, $chain, $finalStatus] = $redirects[$destination];
                if (in_array($state, ['single', 'chain'], true) && $finalStatus >= 200 && $finalStatus < 300) {
                    $terminal = end($chain);
                    if ($terminal !== $source) {
                        $viaRedirect[$terminal][$source] = true;
                    }
                }
            }
        }
        $rootAnalyzed = count(array_filter($records, fn ($row) => $row['root'] && $row['analyzed']));
        $rows = [];
        $issues = [];
        $isolated = [];
        $analyzed = 0;
        foreach ($records as $url => $row) {
            $analyzed += (int) $row['analyzed'];
            $row['incoming'] = count($incoming[$url]);
            $row['incoming_from'] = array_slice(array_keys($incoming[$url]), 0, 5);
            $row['incoming_via_redirect'] = count($viaRedirect[$url]);
            $row['incoming_via_from'] = array_slice(array_keys($viaRedirect[$url]), 0, 5);
            $row['outgoing'] = $row['analyzed'] ? count($row['links']) : null;
            $row['outgoing_to'] = array_slice($row['links'], 0, 5);
            unset($row['links']);
            [$row['redirect_state'], $row['redirect_chain'], $row['redirect_final_status']] = $redirects[$url];
            $rows[] = $row;
            if ($row['link_limited']) {
                $warnings[] = 'html_links_limited';
            }
            if ($row['error'] !== null || ($row['status'] === 200 && !$row['analyzed'])) {
                $warnings[] = 'incomplete_page_observation';
            }
            if ($rootAnalyzed > 0 && $row['expected'] && !$row['root'] && $row['analyzed'] && $row['incoming'] === 0 && $row['incoming_via_redirect'] === 0 && !isset($rootLandings[$url])) {
                $isolated[] = $url;
            }
            array_push($issues, ...$this->issues($row));
        }

        usort($issues, static fn ($a, $b) => ($b['priority'] <=> $a['priority']) ?: strcmp($a['url'], $b['url']));
        $report = [
            'request_limit' => $limit, 'requests' => $requests, 'stop_reason' => $stop,
            'roots_count' => count($roots), 'roots_analyzed' => $rootAnalyzed,
            'expected_count' => count($expected), 'expected_checked' => count(array_intersect_key($records, $expectedSet)),
            'inventory_at' => $seed['inventory_at'], 'warnings' => array_values(array_unique($warnings)),
            'robots_status' => $robots->status, 'robots_error' => $robots->error,
            'received' => $received, 'analyzed' => $analyzed,
            'issue_count' => count($issues), 'isolated_count' => count($isolated),
            'rows' => $rows, 'issues' => $issues, 'isolated' => $isolated,
        ];
        $this->store->save($report, $token);

        return $report;
    }

    private function eligible(array $urls): array
    {
        $valid = [];
        foreach ($urls as $url) {
            $page = $this->urls->page($url);
            if ($page !== null) {
                $valid[$page] = true;
            }
        }
        return array_keys($valid);
    }

    private function take(SplQueue $queue, array $records): ?array
    {
        while (!$queue->isEmpty()) {
            $next = $queue->dequeue();
            if (!isset($records[$next[0]])) {
                return $next;
            }
        }
        return null;
    }

    /** Summarize only observed redirect hops; unresolved destinations are not HTTP failures. */
    private function redirect(string $url, array $records): array
    {
        if ($records[$url]['error'] !== null || !in_array($records[$url]['status'], self::REDIRECTS, true)) {
            return [null, [], null];
        }
        $chain = [$url];
        $seen = [$url => true];
        $current = $records[$url];
        $hops = 0;
        while (in_array($current['status'], self::REDIRECTS, true) && $current['error'] === null) {
            if ($current['redirect_problem'] !== null) {
                return [$current['redirect_problem'], $chain, null];
            }
            $target = $current['redirect_to'];
            if ($target === null) {
                return ['unchecked', $chain, null];
            }
            $hops++;
            $chain[] = $target;
            if (isset($seen[$target])) {
                return ['loop', $chain, null];
            }
            if ($hops > self::HOPS) {
                return ['hop_limit', $chain, null];
            }
            $seen[$target] = true;
            if (!isset($records[$target])) {
                return [$hops >= self::HOPS ? 'hop_limit' : 'unchecked', $chain, null];
            }
            $current = $records[$target];
        }
        if ($current['error'] !== null) {
            return ['unchecked', $chain, null];
        }
        $status = $current['status'];
        if ($status === 429) {
            return ['destination_rate_limited', $chain, $status];
        }
        if (in_array($status, [401, 403], true)) {
            return ['destination_restricted', $chain, $status];
        }
        if ($status >= 400) {
            return ['destination_error', $chain, $status];
        }
        if ($status < 200 || $status >= 300) {
            return ['destination_other_status', $chain, $status];
        }
        return [$hops > 1 ? 'chain' : 'single', $chain, $status];
    }

    private function issues(array $row): array
    {
        if ($row['error'] !== null) {
            return [];
        }
        $items = [];
        $evidence = ['http_status' => $row['status'], 'observed_incoming' => $row['incoming'],
            'incoming_from' => $row['incoming_from'], 'expected_indexable' => $row['expected']];
        if (in_array($row['status'], [404, 410], true) || ($row['status'] >= 500 && $row['status'] <= 599)) {
            $items[] = ['kind' => 'crawl_http_error', 'url' => $row['url'], 'priority' => $row['status'] >= 500 ? 95 : 85, 'evidence' => $evidence];
        }
        if (in_array($row['redirect_state'], ['loop', 'chain', 'hop_limit', 'destination_error', 'missing_or_multiple_location'], true)
            || ($row['expected'] && $row['redirect_state'] !== null)) {
            $items[] = ['kind' => 'crawl_redirect_review', 'url' => $row['url'],
                'priority' => in_array($row['redirect_state'], ['loop', 'destination_error'], true) ? 92 : 70,
                'evidence' => [...$evidence, 'redirect_state' => $row['redirect_state'], 'redirect_chain' => $row['redirect_chain'],
                    'redirect_final_status' => $row['redirect_final_status']]];
        }
        if ($row['expected'] && $row['analyzed'] && ($row['noindex'] || $row['canonical_state'] !== 'self')) {
            $items[] = ['kind' => 'crawl_meta_review', 'url' => $row['url'], 'priority' => $row['noindex'] ? 90 : 75,
                'evidence' => [...$evidence, 'noindex' => $row['noindex'], 'nofollow' => $row['nofollow'],
                    'canonical_state' => $row['canonical_state'], 'canonical_urls' => $row['canonical_urls']]];
        }
        if ($row['expected'] && $row['analyzed'] && $row['title_hash'] !== null && $row['title'] === '') {
            $items[] = ['kind' => 'crawl_title_review', 'url' => $row['url'], 'priority' => 75,
                'evidence' => [...$evidence, 'title_missing' => true]];
        }
        return $items;
    }
}
