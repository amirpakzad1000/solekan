<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Infrastructure\Services\SlugHistoryService;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;
use Symfony\Component\HttpFoundation\Response;

final class SeoSlugRedirectMiddleware
{
    public function __construct(
        private readonly SlugHistoryService $slugHistoryService,
        private readonly ?SeoableResolverInterface $seoableResolver = null,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');
        $segments = explode('/', $path);

        if (count($segments) >= 2) {
            $context = null;
            $slug = null;

            if (count($segments) >= 3 && $segments[0] === 'store') {
                if ($segments[1] === 'category') {
                    $context = 'category';
                    $slug = $segments[2] ?? null;
                } elseif ($segments[1] === 'brand') {
                    $context = 'brand';
                    $slug = $segments[2] ?? null;
                } elseif ($segments[1] === 'products') {
                    $context = 'store';
                    $slug = $segments[2] ?? null;
                }
            } else {
                $context = $this->mapPathToContext($segments[0]);
                $slug = $segments[1] ?? null;
            }

            if ($context !== null && $slug !== null) {
                $redirectUrl = $this->slugHistoryService->findRedirectUrl($slug, $context);

                if (
                    $redirectUrl !== null
                    && SeoUrlNormalizer::isSafeRedirectTarget($redirectUrl, $request->getHost())
                ) {
                    return redirect($redirectUrl, 301);
                }
            }
        }

        return $next($request);
    }

    private function mapPathToContext(string $pathSegment): ?string
    {
        $configuredMap = $this->seoableResolver?->pathMap() ?? (array) config('seo.redirects.path_map', []);
        if (isset($configuredMap[$pathSegment])) {
            return (string) $configuredMap[$pathSegment];
        }

        return match ($pathSegment) {
            'products' => 'store',
            'articles' => 'article',
            'categories' => 'category',
            'brands' => 'brand',
            'pages' => 'page',
            default => null,
        };
    }
}
