<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

/**
 * Compare actual observations, not the disappearance of an issue from a bounded sample.
 * "New" means a known non-issue became an observed issue; "resolved" is the inverse.
 */
final class CrawlRegressionComparator
{
    private const REDIRECTS = [301, 302, 303, 307, 308];
    private const REDIRECT_PROBLEMS = ['loop', 'chain', 'destination_error', 'missing_or_multiple_location'];

    public function compare(array $before, array $after): array
    {
        $old = array_column($before['rows'], null, 'url');
        $new = array_column($after['rows'], null, 'url');
        $counts = array_fill_keys(['new', 'resolved', 'persistent', 'changed', 'unconfirmed'], 0);
        $coverage = [
            'common' => count(array_intersect_key($old, $new)),
            'common_complete' => 0,
            'common_html' => 0,
            'only_before' => count(array_diff_key($old, $new)),
            'only_after' => count(array_diff_key($new, $old)),
        ];
        $events = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $url) {
            $previous = $old[$url] ?? null;
            $current = $new[$url] ?? null;
            $coverage['common_complete'] += (int) (($previous['complete'] ?? false) && ($current['complete'] ?? false));
            $coverage['common_html'] += (int) (($previous['html'] ?? false) && ($current['html'] ?? false));

            $oldFacts = $this->facts($previous);
            $newFacts = $this->facts($current);
            foreach ($oldFacts as $field => $a) {
                $b = $newFacts[$field];
                // A known single hop becomes a review issue only when the URL is expected.
                // Eligibility alone must not be reported as a newly broken/fixed redirect.
                if ($field === 'redirect' && ($previous['redirect_state'] ?? null) === 'single'
                    && ($current['redirect_state'] ?? null) === 'single' && $previous['expected'] !== $current['expected']) {
                    if (!$previous['expected']) {
                        $a['issue'] = null;
                    } else {
                        $b['issue'] = null;
                    }
                }
                // An assessment is true=issue, false=known clear, null=not assessable.
                // Informational changes may still be observed even without an assessment.
                $different = $a['known'] && $b['known'] && $a['signature'] !== $b['signature'];
                $kind = match (true) {
                    $a['issue'] === false && $b['issue'] === true => 'new',
                    $a['issue'] === true && $b['issue'] === false => 'resolved',
                    $a['issue'] === true && $b['issue'] === true => 'persistent',
                    $a['issue'] === true || $b['issue'] === true => 'unconfirmed',
                    $different => 'changed',
                    default => null,
                };
                if ($kind === null) {
                    continue;
                }
                $counts[$kind]++;
                $events[] = [
                    'url' => $url, 'field' => $field, 'kind' => $kind,
                    'before' => $a['value'], 'after' => $b['value'],
                    'before_assessment' => $a['issue'], 'after_assessment' => $b['issue'],
                    'before_known' => $a['known'], 'after_known' => $b['known'],
                    'before_expected' => $previous['expected'] ?? null,
                    'after_expected' => $current['expected'] ?? null,
                    'value_changed' => $different,
                ];
            }
        }

        $order = array_flip(['new', 'unconfirmed', 'persistent', 'resolved', 'changed']);
        usort($events, static fn ($a, $b) => ($order[$a['kind']] <=> $order[$b['kind']])
            ?: strcmp($a['url'], $b['url']) ?: strcmp($a['field'], $b['field']));

        return compact('counts', 'coverage', 'events');
    }

    private function facts(?array $row): array
    {
        $unknown = $this->fact(false, null, null);
        $facts = array_fill_keys(['http', 'redirect', 'canonical', 'noindex', 'nofollow', 'title'], $unknown);
        if ($row === null || !$row['complete']) {
            return $facts;
        }
        $status = $row['status'];
        $expected = $row['expected'];
        $success = $status >= 200 && $status < 300;
        $redirect = in_array($status, self::REDIRECTS, true);
        $httpIssue = in_array($status, [404, 410], true) || ($status >= 500 && $status <= 599);
        $facts['http'] = $this->fact(true, $httpIssue ? true : (($success || $redirect) ? false : null), (string) $status);

        if ($success) {
            $facts['redirect'] = $this->fact(true, false, 'none');
        } elseif ($redirect && $row['redirect_state'] !== null) {
            $state = $row['redirect_state'];
            // Do not call an unchecked, restricted, outside-scope or budget-limited
            // destination healthy (or broken). A verified single hop is a review
            // issue only for a URL explicitly expected to be indexable.
            $assessment = $state === 'single' ? $expected
                : (in_array($state, self::REDIRECT_PROBLEMS, true) ? true : null);
            $facts['redirect'] = $this->fact(true, $assessment,
                $state . ($row['redirect_target'] ? ' · ' . $row['redirect_target'] : '')
                    . ($row['redirect_final_status'] ? ' · HTTP ' . $row['redirect_final_status'] : ''),
                [$state, $row['redirect_hash'], $row['redirect_final_status']]);
        }

        if (!$row['html']) {
            return $facts;
        }
        if ($row['canonical_state'] !== null) {
            $state = $row['canonical_state'];
            $facts['canonical'] = $this->fact(true, $expected ? $state !== 'self' : null,
                $state . ($row['canonical_target'] ? ' · ' . $row['canonical_target'] : ''),
                [$state, $row['canonical_hash']]);
        }
        if (is_bool($row['noindex'])) {
            $facts['noindex'] = $this->fact(true, $expected ? $row['noindex'] : null, $row['noindex'] ? 'noindex' : 'noindex: absent');
        }
        if (is_bool($row['nofollow'])) {
            $facts['nofollow'] = $this->fact(true, null, $row['nofollow'] ? 'nofollow' : 'nofollow: absent');
        }
        if ($row['title_hash'] !== null && $row['title'] !== null) {
            $facts['title'] = $this->fact(true, $expected ? $row['title'] === '' : null, $row['title'], $row['title_hash']);
        }
        return $facts;
    }

    private function fact(bool $known, ?bool $issue, ?string $value, string|array|null $signature = null): array
    {
        return ['known' => $known, 'issue' => $issue, 'value' => $value, 'signature' => $signature ?? $value];
    }
}
