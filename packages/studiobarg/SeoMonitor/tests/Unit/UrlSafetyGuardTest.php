<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\HttpUrlSafetyGuard;

final class UrlSafetyGuardTest extends TestCase
{
    public function test_allows_public_http_and_https_urls(): void
    {
        $guard = new HttpUrlSafetyGuard(
            allowedSchemes: ['http', 'https'],
            dnsResolver: static fn (string $host): array => ['93.184.216.34']
        );

        $this->assertTrue($guard->isSafeUrl('https://example.com/sitemap.xml'));
        $this->assertTrue($guard->isSafeUrl('http://example.org/robots.txt'));
    }

    public function test_blocks_non_http_schemes_and_credentials(): void
    {
        $guard = new HttpUrlSafetyGuard(
            allowedSchemes: ['http', 'https'],
            dnsResolver: static fn (string $host): array => ['93.184.216.34']
        );

        $this->assertFalse($guard->isSafeUrl('file:///etc/passwd'));
        $this->assertFalse($guard->isSafeUrl('ftp://example.com/file'));
        $this->assertFalse($guard->isSafeUrl('javascript:alert(1)'));
        $this->assertFalse($guard->isSafeUrl('https://user:pass@example.com/'));
    }

    public function test_blocks_loopback_private_and_link_local_ips(): void
    {
        $guard = new HttpUrlSafetyGuard(
            allowedSchemes: ['http', 'https'],
            dnsResolver: static fn (string $host): array => match ($host) {
                'rebind.example.com' => ['127.0.0.1'],
                'metadata.example.com' => ['169.254.169.254'],
                'internal.example.com' => ['10.0.0.5'],
                default => [],
            }
        );

        $this->assertFalse($guard->isSafeUrl('http://localhost/admin'));
        $this->assertFalse($guard->isSafeUrl('http://127.0.0.1/admin'));
        $this->assertFalse($guard->isSafeUrl('http://[::1]/admin'));
        $this->assertFalse($guard->isSafeUrl('http://169.254.169.254/latest/meta-data/'));
        $this->assertFalse($guard->isSafeUrl('http://192.168.1.10/'));
        $this->assertFalse($guard->isSafeUrl('http://10.10.0.1/'));
        $this->assertFalse($guard->isSafeUrl('http://172.16.0.1/'));
        $this->assertFalse($guard->isSafeUrl('https://rebind.example.com/'));
        $this->assertFalse($guard->isSafeUrl('https://metadata.example.com/'));
        $this->assertFalse($guard->isSafeUrl('https://internal.example.com/'));
        $this->assertFalse($guard->isSafeUrl('https://unresolvable.example.com/'));

        $this->expectException(InvalidArgumentException::class);
        $guard->assertSafeUrl('http://169.254.169.254/latest/meta-data/');
    }
}
