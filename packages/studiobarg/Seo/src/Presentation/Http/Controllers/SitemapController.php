<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Http\Controllers;

use Illuminate\Http\Response;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;

final class SitemapController
{
    public function __construct(private readonly SitemapGenerator $sitemapGenerator) {}

    public function locale(string $locale): Response
    {
        abort_unless(in_array($locale, (array) config('seo.locales', []), true), 404);
        try {
            return $this->xml($this->sitemapGenerator->localeXml($locale));
        } catch (\OverflowException $e) {
            report($e);
            abort(503, 'Sitemap temporarily unavailable.');
        }
    }

    public function fa(): Response { return $this->locale('fa'); }
    public function en(): Response { return $this->locale('en'); }

    public function index(): Response
    {
        return $this->xml($this->sitemapGenerator->generateLocaleSitemapIndex(true, null, false));
    }

    private function xml(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
