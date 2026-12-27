<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Application\DTOs\CrawlResponse;
use Studiobarg\SeoMonitor\Application\Services\CrawlUrlPolicy;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlTransportInterface;

/** A single anonymous GET, with validated DNS pinned to the socket, no proxies/redirection. */
final class PinnedCurlCrawlerTransport implements CrawlTransportInterface
{
    private ?string $origin = null;
    private ?string $ip = null;

    public function __construct(
        private readonly CrawlUrlPolicy $policy,
        private readonly CrawlAddressResolver $addresses,
    ) {}

    public function initialize(): void
    {
        if (!extension_loaded('curl')) {
            throw new \RuntimeException('Enable the PHP cURL extension before crawling.');
        }
        $this->origin = $this->policy->origin();
        $host = (string) parse_url($this->origin, PHP_URL_HOST);
        $this->ip = $this->addresses->resolve($host, $this->policy->allowLoopback());
        $scheme = (string) parse_url($this->origin, PHP_URL_SCHEME);
        $port = parse_url($this->origin, PHP_URL_PORT) ?? ($scheme === 'https' ? 443 : 80);
        if ($port !== ($scheme === 'https' ? 443 : 80) && $this->ip !== '127.0.0.1') {
            throw new \RuntimeException('Custom ports require a validated local loopback target.');
        }
    }

    public function fetch(string $url, int $timeoutMs): CrawlResponse
    {
        if ($this->ip === null || $this->origin !== $this->policy->origin() || !$this->policy->allows($url)) {
            throw new \RuntimeException('Crawler request outside initialized public scope.');
        }
        $host = (string) parse_url($this->origin, PHP_URL_HOST);
        $scheme = (string) parse_url($this->origin, PHP_URL_SCHEME);
        $port = parse_url($this->origin, PHP_URL_PORT) ?? ($scheme === 'https' ? 443 : 80);
        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Could not initialize cURL.');
        }
        $headers = [];
        $headerBytes = 0;
        $body = '';
        $limitError = null;
        $options = [
            CURLOPT_HTTPGET => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXREDIRS => 0,
            CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NETRC => CURL_NETRC_IGNORED, CURLOPT_HTTPAUTH => CURLAUTH_NONE,
            CURLOPT_USERAGENT => 'StudioBargSeoAudit/1.0',
            CURLOPT_HTTPHEADER => ['Accept: text/html, application/xhtml+xml, text/plain;q=0.8', 'Connection: close'],
            CURLOPT_ENCODING => '', CURLOPT_TIMEOUT_MS => max(1, min(8000, $timeoutMs)),
            CURLOPT_CONNECTTIMEOUT_MS => max(1, min(3000, $timeoutMs)), CURLOPT_NOSIGNAL => true,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers, &$headerBytes, &$limitError): int {
                $headerBytes += strlen($line);
                if ($headerBytes > 32_768) {
                    $limitError = 'header_limit';
                    return 0;
                }
                if (preg_match('/^HTTP\//i', $line)) {
                    $headers = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $name = strtolower(trim($name));
                    if (in_array($name, ['content-type', 'location', 'x-robots-tag', 'link'], true)) {
                        $headers[$name][] = trim($value);
                    }
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$limitError): int {
                if (strlen($body) + strlen($chunk) > 1_000_000) {
                    $limitError = 'body_limit';
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        // For a DNS hostname the explicit host:port IP mapping eliminates a second DNS lookup.
        // An IPv4 literal already names the exact validated destination.
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            $options[CURLOPT_RESOLVE] = [$host . ':' . $port . ':' . $this->ip];
        }
        try {
            if (!curl_setopt_array($handle, $options)) {
                throw new \RuntimeException('Required safe cURL options could not be applied.');
            }
            $ok = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $peer = (string) curl_getinfo($handle, CURLINFO_PRIMARY_IP);
            if (($ok !== false || $peer !== '') && $peer !== $this->ip) {
                throw new \RuntimeException('Unexpected cURL peer address.');
            }
            if ($ok === false) {
                return new CrawlResponse($status ?: null, [], '', $limitError ?? (curl_errno($handle) === CURLE_OPERATION_TIMEDOUT ? 'timeout' : 'transport_error'));
            }
            return new CrawlResponse($status ?: null, $headers, $body, $status > 0 ? null : 'transport_error');
        } finally {
            curl_close($handle);
        }
    }
}
