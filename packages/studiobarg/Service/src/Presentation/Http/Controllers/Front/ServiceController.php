<?php

namespace Studiobarg\Service\Presentation\Http\Controllers\Front;

use Illuminate\Routing\Controller;
use Studiobarg\Service\Application\Contracts\RelatedPortfolioCardsQueryInterface;
use Studiobarg\Service\Application\Contracts\ServiceCommentsQueryInterface;
use Studiobarg\Service\Application\Contracts\ServiceTeamMembersQueryInterface;
use Studiobarg\Service\Presentation\Support\ServiceSectionPresentation;
use Studiobarg\Service\Presentation\Support\ServicePlanComparison;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Database\Eloquent\Builder;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

class ServiceController extends Controller
{
    public function __construct(
        protected ServiceRepositoryInterface $serviceRepository,
    )
    {
    }

    /**
     * Display a listing of services
     */
    public function index(Request $request, string $locale): View
    {
        $services = $this->filteredServices($request, $locale)->paginate(12)->withQueryString();

        return view('service::frontend.list', compact('services', 'locale'));
    }

    private function publicServices(string $locale): Builder
    {
        return ServiceModel::query()
            ->published()
            ->whereHas('translations', fn (Builder $query) => $query
                ->where('locale', $locale)->whereNotNull('title')->whereRaw("TRIM(title) <> ''"))
            ->whereHas('slugs', fn (Builder $query) => $query
                ->where('locale', $locale)->where('status', 'active')->whereNotNull('slug')->whereRaw("TRIM(slug) <> ''"))
            ->with(['translations', 'category', 'slugs', 'media']);
    }

    private function filteredServices(Request $request, string $locale): Builder
    {
        $query = $this->publicServices($locale);
        $search = trim($request->string('q')->toString());
        $categoryIds = $request->input('category_ids', []);
        $categoryIds = is_array($categoryIds)
            ? array_values(array_filter($categoryIds, fn ($id) => is_string($id) && Str::isUuid($id)))
            : [];

        if ($search !== '') {
            $query->whereHas('translations', fn (Builder $translation) => $translation
                ->where('locale', $locale)
                ->where(fn (Builder $fields) => $fields
                    ->where('title', 'like', '%' . $search . '%')
                    ->orWhere('short_description', 'like', '%' . $search . '%')));
        }

        if ($categoryIds !== []) {
            $query->whereIn('category_id', $categoryIds);
        }

        return $query->orderBy('order')->orderByDesc('created_at')->orderBy('id');
    }

    /**
     * Get all active services (API endpoint)
     */
    public function active(string $locale): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->serviceRepository->getActiveServices(),
            'message' => 'Active services retrieved successfully',
        ]);
    }

    /**
     * Resolve a ServiceModel from a slug by looking up the centralized slugs table.
     */
    private function resolveServiceBySlug(string $slug, string $locale): ?ServiceModel
    {
        // Look up full path match first (e.g. /fa/services/my-slug)
        $slugRecord = \Illuminate\Support\Facades\DB::table('slugs')
            ->where('model_type', 'service')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)
                  ->orWhere('slug', 'like', "%/{$slug}");
            })
            ->first();

        if (!$slugRecord) {
            return null;
        }

        return $this->publicServices($locale)->find($slugRecord->model_id);
    }

    /**
     * Display the specified service under its category.
     * Route: /services/{category}/{service}
     */
    public function showNested(string $locale, string $category, string $service): RedirectResponse|View
    {
        $serviceModel = $this->resolveServiceBySlug($service, $locale);

        if (!$serviceModel) {
            abort(404);
        }

        // Canonical URL redirect if category slug doesn't match
        if ($serviceModel->category && !empty($serviceModel->category->slug) && !empty($serviceModel->slug) && $serviceModel->category->slug !== $category) {
            return redirect()->route('services.category.service.show', [
                'locale' => $locale,
                'category' => $serviceModel->category->slug,
                'service' => $serviceModel->slug,
            ], 301);
        }

        return $this->renderServiceDetail($locale, $serviceModel);
    }

    /**
     * Resolve a single slug as either a category or a service.
     * Route: /services/{slug}
     */
    public function showBySlug(string $locale, string $slug): RedirectResponse|View
    {
        // First: try to find a category with this slug via slugs table
        try {
            $categoryEntity = \Illuminate\Support\Facades\DB::table('slugs')
                ->where('slug', $slug)
                ->where('locale', $locale)
                ->where('model_type', 'category')
                ->where('status', 'active')
                ->first();

            if ($categoryEntity) {
                $category = \Studiobarg\Category\Infrastructure\EloquentCategory::query()
                    ->where('id', $categoryEntity->model_id)
                    ->where('type', 'service')
                    ->where('is_active', true)
                    ->first();

                if ($category) {
                    $services = $this->filteredServices(request(), $locale)
                        ->where('category_id', $category->id)
                        ->paginate(12)->withQueryString();
                    return view('service::frontend.list', compact('services', 'category', 'locale'));
                }
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // slugs table may not exist - skip category lookup
        }

        // Second: try to find a service with this slug via centralized slugs table
        $serviceModel = $this->resolveServiceBySlug($slug, $locale);

        if ($serviceModel) {
            // If service has a category with slug, redirect to canonical nested URL
            if ($serviceModel->category && $serviceModel->category->slug && $serviceModel->slug) {
                return redirect()->route('services.category.service.show', [
                    'locale' => $locale,
                    'category' => $serviceModel->category->slug,
                    'service' => $serviceModel->slug,
                ], 301);
            }

            return $this->renderServiceDetail($locale, $serviceModel);
        }

        abort(404);
    }

    /**
     * Display service directly by slug (without category prefix).
     * If service has a category, redirect to canonical nested URL.
     */
    public function showDirect(string $locale, ServiceModel $service): RedirectResponse|View
    {
        $service = $this->publicServices($locale)->findOrFail($service->id);

        if ($service->category && !empty($service->category->slug) && !empty($service->slug)) {
            return redirect()->route('services.category.service.show', [
                'locale' => $locale,
                'category' => $service->category->slug,
                'service' => $service->slug,
            ], 301);
        }

        return $this->renderServiceDetail($locale, $service);
    }

    /**
     * Shared rendering logic for service detail page.
     */
    private function renderServiceDetail(string $locale, ServiceModel $service): View
    {
        $service->loadMissing([
            'sections' => fn ($query) => $query->where('is_active', true),
            'sections.translations', 'sections.media',
            'plans' => fn ($query) => $query->where('is_active', true),
            'plans.translations', 'translations', 'category', 'media', 'slugs',
        ]);

        $relatedServices = $this->publicServices($locale)
            ->where('id', '<>', $service->id)
            ->when($service->category_id, fn ($query) => $query
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$service->category_id]))
            ->orderBy('order')->orderBy('id')->limit(6)->get();

        $visiblePlans = ServicePlanComparison::visiblePlans($service->plans, $locale);
        $comparisonSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'plan_comparison', $locale);
        $planComparison = $comparisonSection ? ServicePlanComparison::build($visiblePlans, $locale) : null;

        $statisticCounts = ['active_plans' => count($visiblePlans)];
        $portfolioSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'portfolio', $locale);
        $relatedPortfolioCards = [];
        $needsPortfolioCount = ServiceSectionPresentation::usesStatisticSource($service->sections, 'related_portfolios', $locale);
        if (($portfolioSection || $needsPortfolioCount) && app()->bound(RelatedPortfolioCardsQueryInterface::class)) {
            try {
                $portfolioQuery = app(RelatedPortfolioCardsQueryInterface::class);
                if ($portfolioSection) {
                    $relatedPortfolioCards = $portfolioQuery->forService(
                        (string) $service->id,
                        $locale,
                        ServiceSectionPresentation::portfolioLimit(is_array($portfolioSection->settings) ? $portfolioSection->settings : [])
                    );
                }
                if ($needsPortfolioCount) {
                    $statisticCounts['related_portfolios'] = $portfolioQuery->countForService((string) $service->id, $locale);
                }
            } catch (\Throwable $exception) {
                // Optional integration failures must not break the service detail page.
                report($exception);
            }
        }

        $relatedSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'related_services', $locale);
        $sectionRelatedServices = collect();
        if ($relatedSection) {
            $settings = is_array($relatedSection->settings) ? $relatedSection->settings : [];
            $limit = ServiceSectionPresentation::relatedServicesLimit($settings);
            $ids = ServiceSectionPresentation::relatedServiceIds($settings);
            if ($ids !== []) {
                $found = $this->publicServices($locale)->where('id', '<>', $service->id)
                    ->whereIn('id', $ids)->get()->keyBy('id');
                $sectionRelatedServices = collect($ids)->map(fn ($id) => $found->get($id))->filter()->take($limit)->values();
            } elseif ($service->category_id) {
                // The sidebar query already prioritizes this category and fetches at most six.
                // Do not fill the content section with services from unrelated categories.
                $sectionRelatedServices = $relatedServices->where('category_id', $service->category_id)->take($limit)->values();
            }
        }

        $articlesSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'related_articles', $locale);
        $relatedArticleLinks = [];
        if ($articlesSection && app()->bound(RelatedContentQueryInterface::class)) {
            try {
                $relatedArticleLinks = app(RelatedContentQueryInterface::class)->forService(
                    (string) $service->id, $locale,
                    ServiceSectionPresentation::relatedArticlesLimit((array) $articlesSection->settings)
                );
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $commentsSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'comments', $locale);
        $serviceComments = null;
        if ($commentsSection && app()->bound(ServiceCommentsQueryInterface::class)) {
            try {
                $page = filter_var(request()->query('service_comments_page', 1), FILTER_VALIDATE_INT);
                $serviceComments = app(ServiceCommentsQueryInterface::class)->forService(
                    (string) $service->id, $page === false ? 1 : max(1, min(1000, $page))
                );
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $teamSection = ServiceSectionPresentation::firstActiveSection($service->sections, 'team', $locale);
        $serviceTeamCards = [];
        if ($teamSection && app()->bound(ServiceTeamMembersQueryInterface::class)) {
            $teamIds = ServiceSectionPresentation::teamMemberIds(is_array($teamSection->settings) ? $teamSection->settings : []);
            if ($teamIds !== []) {
                try {
                    $serviceTeamCards = app(ServiceTeamMembersQueryInterface::class)->selected($teamIds, $locale);
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }

        return view('service::frontend.detail-hybrid', [
            'locale' => $locale,
            'service' => $service,
            'category' => $service->category->slug ?? null,
            'relatedServices' => $relatedServices,
            'portfolioSectionId' => $portfolioSection?->id,
            'relatedPortfolioCards' => $relatedPortfolioCards,
            'comparisonSectionId' => $comparisonSection?->id,
            'planComparison' => $planComparison,
            'statisticCounts' => $statisticCounts,
            'relatedSectionId' => $relatedSection?->id,
            'sectionRelatedServices' => $sectionRelatedServices,
            'articlesSectionId' => $articlesSection?->id,
            'relatedArticleLinks' => $relatedArticleLinks,
            'commentsSectionId' => $commentsSection?->id,
            'serviceComments' => $serviceComments,
            'teamSectionId' => $teamSection?->id,
            'serviceTeamCards' => $serviceTeamCards,
        ]);
    }

    /**
     * Get latest services (API endpoint)
     */
    public function latest(string $locale): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->serviceRepository->latest(8),
            'message' => 'Latest services retrieved successfully',
        ]);
    }

    public function rss(string $locale): Response
    {
        return response('RSS feed not available.', 410)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('X-Robots-Tag', 'noindex');
    }

    public function sitemap(string $locale): RedirectResponse|Response
    {
        $mode = config('seo.sitemap.service_endpoint.mode', 'redirect');

        if ($mode === 'disabled') {
            return response('', 404)->header('X-Robots-Tag', 'noindex');
        }

        $baseUrl = rtrim(config('app.url', ''), '/');
        $sitemapUrl = $baseUrl . '/storage/sitemaps/sitemap-service.xml';

        return redirect()->away($sitemapUrl, 301);
    }
}
