<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface;

final class LaravelBaseUrlProvider implements BaseUrlProviderInterface
{
    public function getBaseUrl(): string
    {
        $baseUrl = config('seo.base_url') ?: config('app.url');

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            $request = app()->bound('request') ? app('request') : null;
            $baseUrl = ($request !== null && method_exists($request, 'getSchemeAndHttpHost'))
                ? $request->getSchemeAndHttpHost()
                : null;
        }

        $baseUrl = is_string($baseUrl) && trim($baseUrl) !== ''
            ? trim($baseUrl)
            : 'http://localhost';

        if (! preg_match('#^https?://#i', $baseUrl)) {
            $baseUrl = 'https://' . ltrim($baseUrl, '/');
        }

        return rtrim($baseUrl, '/');
    }
}
