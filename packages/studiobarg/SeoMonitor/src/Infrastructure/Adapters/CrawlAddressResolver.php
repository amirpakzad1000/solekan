<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

/** Select exactly one validated IPv4 result for a pinned connection. */
final class CrawlAddressResolver
{
    private \Closure $lookup;

    public function __construct(?callable $lookup = null)
    {
        $this->lookup = $lookup === null
            ? static fn (string $host): array => gethostbynamel($host) ?: []
            : \Closure::fromCallable($lookup);
    }

    public function resolve(string $host, bool $allowLoopback): string
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            ? [$host] : array_values(array_unique(($this->lookup)($host)));
        if ($ips === []) {
            throw new \RuntimeException('Crawler origin has no usable IPv4 resolution.');
        }
        foreach ($ips as $ip) {
            if ($allowLoopback && $ip === '127.0.0.1') {
                continue;
            }
            if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false
                || (int) explode('.', $ip)[0] >= 224) {
                throw new \RuntimeException('Crawler DNS result rejected: non-global IPv4 address.');
            }
        }
        if (in_array('127.0.0.1', $ips, true) && count($ips) !== 1) {
            throw new \RuntimeException('Mixed local and public DNS results are not allowed.');
        }
        return $ips[0];
    }
}
