<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use InvalidArgumentException;
use Studiobarg\SeoMonitor\Domain\Ports\UrlSafetyValidatorInterface;

/**
 * SSRF protection guard for outbound HTTP/URL verification.
 * Validates http/https schemes and blocks private, loopback, link-local,
 * and reserved IP ranges after DNS resolution.
 */
final class HttpUrlSafetyGuard implements UrlSafetyValidatorInterface
{
    /** @var callable(string): list<string> */
    private $dnsResolver;

    /**
     * @param list<string> $allowedSchemes
     * @param callable(string): list<string>|null $dnsResolver
     */
    public function __construct(
        private readonly array $allowedSchemes = ['http', 'https'],
        ?callable $dnsResolver = null
    ) {
        $this->dnsResolver = $dnsResolver ?? [$this, 'resolveHostIps'];
    }

    public function isSafeUrl(string $url): bool
    {
        try {
            $this->assertSafeUrl($url);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function assertSafeUrl(string $url): void
    {
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > 2048) {
            throw new InvalidArgumentException('URL is empty or exceeds maximum allowed length.');
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Malformed URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, $this->allowedSchemes, true)) {
            throw new InvalidArgumentException(sprintf('Disallowed URL scheme [%s].', $scheme));
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URL credentials are not allowed.');
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Local or internal hostnames are blocked.');
        }

        // If host is already an IP literal, validate it directly without DNS lookup
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $this->assertPublicIp($host);

            return;
        }

        $ips = ($this->dnsResolver)($host);
        if ($ips === []) {
            throw new InvalidArgumentException(sprintf('Host [%s] could not be resolved.', $host));
        }

        foreach ($ips as $ip) {
            $this->assertPublicIp($ip);
        }
    }

    private function assertPublicIp(string $ip): void
    {
        $valid = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($valid === false) {
            throw new InvalidArgumentException(sprintf('Target IP [%s] resolves to a private, loopback, link-local, or reserved range.', $ip));
        }
    }

    /**
     * @return list<string>
     */
    private function resolveHostIps(string $host): array
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (isset($record['ip']) && is_string($record['ip'])) {
                        $ips[] = $record['ip'];
                    } elseif (isset($record['ipv6']) && is_string($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        if ($ips === [] && function_exists('gethostbynamel')) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                foreach ($v4 as $ip) {
                    if (is_string($ip)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
