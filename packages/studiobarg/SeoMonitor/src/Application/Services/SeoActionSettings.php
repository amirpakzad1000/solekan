<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

final class SeoActionSettings
{
    public function __construct(private readonly SearchConsoleSettings $searchConsole) {}

    public function enabled(): bool
    {
        return (bool) config('seo-monitor.actions.enabled', true);
    }

    /** @return array<string, string> */
    public function scopes(): array
    {
        $scopes = ['local' => hash('sha256', 'local:' . rtrim((string) config('app.url'), '/'))];
        if ($this->searchConsole->enabled()) {
            try {
                $scopes['gsc'] = $this->searchConsole->key();
            } catch (SearchConsoleException) {
                // Local editorial and technical actions remain usable with an unconfigured property.
            }
        }
        return $scopes;
    }

    public function sampleSize(): int
    {
        return max(1, min(250, (int) config('seo-monitor.actions.article_sample_size', 100)));
    }
}
