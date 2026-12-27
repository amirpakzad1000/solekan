<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Studiobarg\SeoMonitor\Application\DTOs\UrlInspectionResult;
use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlInspectionPortInterface;

final class GoogleSearchConsoleAdapter implements SearchConsolePortInterface, UrlInspectionPortInterface
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';
    private const BASE = 'https://www.googleapis.com/webmasters/v3/sites/';
    private ?string $token = null;
    private int $expiresAt = 0;

    public function verify(string $property): void
    {
        $result = $this->request(self::BASE . rawurlencode($property), null);
        if (! in_array($result['permissionLevel'] ?? null, ['siteOwner', 'siteFullUser', 'siteRestrictedUser'], true)) {
            throw new SearchConsoleException('Search Console property access is not available.');
        }
    }

    public function query(string $property, array $parameters): array
    {
        $result = $this->request(self::BASE . rawurlencode($property) . '/searchAnalytics/query', $parameters);
        $rows = $result['rows'] ?? [];
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new SearchConsoleException('Search Console returned unexpected rows.');
        }

        return $rows;
    }

    public function inspect(string $property, string $url): UrlInspectionResult
    {
        return UrlInspectionResult::fromGoogle($this->request(
            'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',
            ['inspectionUrl' => $url, 'siteUrl' => $property, 'languageCode' => 'en-US'],
        ));
    }

    private function request(string $url, ?array $payload): array
    {
        $token = $this->accessToken();

        try {
            $http = Http::acceptJson()->withToken($token)->connectTimeout(5)->timeout(30)->withoutRedirecting();
            $response = $payload === null
                ? $http->get($url)
                : $http->post($url, $payload);
        } catch (\Throwable) {
            // Do not leak credentials, request headers, or Google's response bodies.
            throw new SearchConsoleException('Search Console request failed. Check connectivity.');
        }

        if (! $response->successful()) {
            throw new SearchConsoleException('Search Console request failed (HTTP ' . $response->status() . '). Check property permissions or quota.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new SearchConsoleException('Search Console returned invalid JSON.');
        }

        return $data;
    }

    private function accessToken(): string
    {
        if ($this->token !== null && time() < $this->expiresAt) {
            return $this->token;
        }

        if (! class_exists(ApplicationDefaultCredentials::class)) {
            throw new SearchConsoleException('Install google/auth before enabling Search Console.');
        }

        try {
            $handler = HttpHandlerFactory::build(new Client([
                'connect_timeout' => 5, 'timeout' => 30, 'allow_redirects' => false,
            ]));
            $path = config('seo-monitor.search_console.credentials_path');
            if (is_string($path) && $path !== '') {
                if (! is_file($path) || ! is_readable($path) || filesize($path) > 65536) {
                    throw new \RuntimeException();
                }
                $json = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                if (($json['type'] ?? null) !== 'service_account'
                    || ($json['token_uri'] ?? null) !== 'https://oauth2.googleapis.com/token'
                    || empty($json['client_email']) || empty($json['private_key'])) {
                    throw new \RuntimeException();
                }
                $credentials = new ServiceAccountCredentials([self::SCOPE], $json);
            } else {
                $credentials = ApplicationDefaultCredentials::getCredentials([self::SCOPE], $handler);
            }
            $result = $credentials->fetchAuthToken($handler);
            if (! is_string($result['access_token'] ?? null) || $result['access_token'] === '') {
                throw new \RuntimeException();
            }
            $this->token = $result['access_token'];
            $this->expiresAt = time() + max(0, (int) ($result['expires_in'] ?? 300) - 60);

            return $this->token;
        } catch (\Throwable) {
            throw new SearchConsoleException('Google authentication failed. Check the trusted credentials configuration.');
        }
    }
}
