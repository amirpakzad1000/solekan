<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Fixed configured origin + explicit public GET route allowlist. Never dispatch a route here. */
final class CrawlUrlPolicy
{
    private const BLOCKED_SEGMENTS = [
        'admin', 'api', 'maintenance', 'dashboard', 'login', 'logout', 'register', 'password', 'forgot-password',
        'verify-email', 'auth', 'profile', 'forms', 'consultant', 'role-permissions', 'user-panel', 'owner-panel',
        'vendors', 'vendor', 'src', 'front', 'public', 'storage', 'assets', 'build', 'livewire',
        'debugbar', 'telescope', 'horizon', 'sanctum', 'phpmyadmin',
    ];

    public function origin(): string
    {
        $value = trim((string) config('app.url'));
        $parts = parse_url($value);
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', ['', '/'], true)
            || preg_match('/[\x00-\x20\\\\]/', $value)) {
            throw new \RuntimeException('Crawler requires an absolute root APP_URL without credentials, query or fragment.');
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        // IPv4 only. Reject alternate numeric IP spellings, trailing dots, IPv6 and ambiguous host syntax.
        $ipv4 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        $domain = strlen($host) <= 253 && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host);
        if (!$ipv4 && !$domain && $host !== 'localhost') {
            throw new \RuntimeException('Crawler host is not a supported IPv4 address or ASCII DNS name.');
        }
        $default = $scheme === 'https' ? 443 : 80;
        $port = $parts['port'] ?? $default;
        if ($port < 1 || $port > 65535 || ($port !== $default && !$this->allowLoopback())) {
            throw new \RuntimeException('Non-default ports are restricted to explicit local loopback mode.');
        }
        return $scheme . '://' . $host . ($port === $default ? '' : ':' . $port);
    }

    public function allowLoopback(): bool
    {
        return (bool) config('seo-monitor.crawler.allow_loopback', false) && app()->environment('local', 'testing');
    }

    /** Resolve an HTTP reference; discard fragments (never sent), reject queries rather than changing the URL. */
    public function normalize(string $reference, ?string $base = null): ?string
    {
        $reference = trim($reference);
        if ($reference === '' || strlen($reference) > 2048 || preg_match('/[\x00-\x20\\\\]/', $reference)) {
            return null;
        }
        $origin = $this->origin();
        try {
            $uri = UriResolver::resolve(new Uri($base ?? $origin . '/'), new Uri($reference));
            $site = new Uri($origin);
            if ($uri->getScheme() !== $site->getScheme() || strtolower($uri->getHost()) !== $site->getHost()
                || $uri->getPort() !== $site->getPort() || $uri->getUserInfo() !== '' || $uri->getQuery() !== '') {
                return null;
            }
        } catch (\InvalidArgumentException) {
            return null;
        }

        $path = $uri->getPath() ?: '/';
        if ($path === '/robots.txt' || $path === '/') {
            return $origin . $path;
        }
        if (!str_starts_with($path, '/') || str_contains($path, '//')) {
            return null;
        }
        $segments = explode('/', trim($path, '/'));
        if (count($segments) > 5 || (config('seo-monitor.crawler_routes.locale_prefix', false)
            && !in_array($segments[0], (array) config('seo-monitor.crawler_routes.locales', ['fa', 'en']), true))) {
            return null;
        }
        $encoded = [];
        foreach ($segments as $segment) {
            $value = rawurldecode($segment);
            // Reject double encoding, encoded separators, file extensions, controls and reserved endpoints.
            if (!preg_match('/^[\p{L}\p{N}\p{M}_\-\x{200C}\x{200D}]+$/uD', $value)
                || in_array(strtolower($value), self::BLOCKED_SEGMENTS, true)) {
                return null;
            }
            $encoded[] = rawurlencode($value);
        }
        $url = $origin . '/' . implode('/', $encoded) . (str_ends_with($path, '/') ? '/' : '');
        return strlen($url) <= 2048 ? $url : null;
    }

    public function allows(string $url): bool
    {
        if ($this->normalize($url) !== $url) {
            return false;
        }
        if ($url === $this->origin() . '/robots.txt') {
            return true; // Fixed diagnostic resource, not an arbitrary file.
        }
        if ($url === $this->origin() . '/' && config('seo-monitor.crawler_routes.locale_prefix', false)) {
            return false; // Unnamed legacy redirect is outside the localized public route allowlist.
        }
        try {
            $route = Route::getRoutes()->match(Request::create($url, 'GET'));
            return $route->getName() !== null
                && in_array($route->getName(), (array) config('seo-monitor.crawler_routes.public', []), true);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
            return false;
        }
    }

    public function page(string $reference, ?string $base = null): ?string
    {
        $url = $this->normalize($reference, $base);
        return $url !== null && $url !== $this->origin() . '/robots.txt' && $this->allows($url) ? $url : null;
    }
}
