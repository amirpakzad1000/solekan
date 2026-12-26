<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Studiobarg\Seo\Application\Services\SeoReadModelBuilder;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Infrastructure\Services\JsonLdBuilder;

final class SeoController extends Controller
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly SeoReadModelBuilder $readModelBuilder,
        private readonly JsonLdBuilder $jsonLdBuilder
    ) {
    }

    public function head(Request $request): JsonResponse
    {
        $slug = $request->query('slug');
        $context = $request->query('context');

        if (!is_string($slug) || $slug === '' || strlen($slug) > 1024 || !is_string($context) || !preg_match('/^[a-z0-9_-]{1,64}$/D', $context)) {
            return response()->json(['error' => 'Slug and context are required'], 400);
        }

        $seoMeta = $this->repository->findBySlugAndContext($slug, $context);

        if ($seoMeta === null) {
            return response()->json(['error' => 'SEO data not found'], 404);
        }

        $readModel = $this->readModelBuilder->build($seoMeta);

        return response()->json($readModel->toArray());
    }

    public function jsonLd(Request $request): JsonResponse
    {
        $slug = $request->query('slug');
        $context = $request->query('context');
        $entityData = $request->input('entity_data', []);

        if (!is_string($slug) || $slug === '' || strlen($slug) > 1024 || !is_string($context) || !preg_match('/^[a-z0-9_-]{1,64}$/D', $context)) {
            return response()->json(['error' => 'Slug and context are required'], 400);
        }

        $seoMeta = $this->repository->findBySlugAndContext($slug, $context);

        if ($seoMeta === null) {
            return response()->json(['error' => 'SEO data not found'], 404);
        }

        if (!is_array($entityData)) { return response()->json(['error' => 'Invalid entity_data'], 400); }
        $jsonLd = $this->jsonLdBuilder->build($seoMeta, $entityData);

        return response()->json($jsonLd);
    }
}

