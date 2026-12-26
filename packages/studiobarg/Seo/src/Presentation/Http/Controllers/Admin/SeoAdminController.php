<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Http\Controllers\Admin;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\DeleteSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\DeleteSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Seo\Infrastructure\Mappers\SeoMapper;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Presentation\Http\Requests\StoreSeoRequest;
use Studiobarg\Seo\Presentation\Http\Requests\UpdateSeoRequest;

final class SeoAdminController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CreateSeoHandler $createHandler,
        private readonly UpdateSeoHandler $updateHandler,
        private readonly DeleteSeoHandler $deleteHandler,
        private readonly SeoRepositoryInterface $repository,
        private readonly SeoMapper $mapper
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', EloquentSeoMeta::class);

        $query = EloquentSeoMeta::query();

        if ($request->filled('context')) {
            $query->where('context', (string) $request->input('context'));
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $rawSearch = (string) $request->input('search');
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $rawSearch);
            $pattern = "%{$escaped}%";
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw("slug LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("meta_title LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $seoMetas = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('Seo::admin.seo.index', [
            'seoMetas' => $seoMetas,
            'contexts' => $this->availableContexts(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', EloquentSeoMeta::class);

        return view('Seo::admin.seo.create', [
            'contexts' => $this->availableContexts(),
        ]);
    }

    public function store(StoreSeoRequest $request): RedirectResponse
    {
        $this->authorize('create', EloquentSeoMeta::class);
        $metaKeywords = $request->input('meta_keywords');
        if (is_string($metaKeywords)) {
            $metaKeywords = array_filter(array_map('trim', explode(',', $metaKeywords)));
        }

        $dto = new CreateSeoDto(
            $request->input('seoable_id'),
            $request->input('seoable_type'),
            SeoContextType::fromString((string) $request->input('context')),
            $request->input('slug'),
            $request->input('meta_title'),
            $request->input('meta_description'),
            $metaKeywords ?? [],
            $request->input('canonical'),
            $request->input('robots', 'index,follow'),
            $request->input('hreflang', []),
            $request->input('og', []),
            $request->input('twitter', []),
            $request->input('structured_data', []),
            $request->input('schema_type'),
            (float) $request->input('sitemap_priority', 0.5),
            $request->input('sitemap_changefreq', 'weekly'),
            $request->boolean('is_active', true),
            $request->input('locale', config('seo.default_locale'))
        );

        $this->createHandler->handle(new CreateSeoCommand($dto));

        return redirect()->route(config('seo.route_name_prefix', 'admin.seo.') . 'index')
            ->with('success', 'SEO meta created successfully');
    }

    public function edit(string $id): View
    {
        $this->authorize('update', EloquentSeoMeta::class);

        $seoMeta = $this->repository->findById($id);

        if ($seoMeta === null) {
            abort(404);
        }

        return view('Seo::admin.seo.edit', [
            'seoMeta' => $this->mapper->toArray($seoMeta),
            'contexts' => $this->availableContexts(),
        ]);
    }

    /**
     * @return array<int, SeoContextType>
     */
    private function availableContexts(): array
    {
        $keys = [];
        if (app()->bound(SeoableResolverInterface::class)) {
            foreach (app(SeoableResolverInterface::class)->registered() as $alias => $definition) {
                $keys[] = (string) ($definition['context'] ?? $alias);
            }
        }

        $configured = (array) config('seo.contexts', ['page']);
        $keys = array_values(array_unique(array_filter(array_merge($keys, $configured))));

        return array_values(array_filter(array_map(
            static fn (string $value): ?SeoContextType => SeoContextType::tryFrom($value),
            $keys
        )));
    }

    public function update(UpdateSeoRequest $request, string $id): RedirectResponse
    {
        $this->authorize('update', EloquentSeoMeta::class);

        $metaKeywords = $request->input('meta_keywords');
        if (is_string($metaKeywords)) {
            $metaKeywords = array_filter(array_map('trim', explode(',', $metaKeywords)));
        }

        $dto = new UpdateSeoDto(
            $request->input('slug'),
            $request->input('meta_title'),
            $request->input('meta_description'),
            $metaKeywords,
            $request->input('canonical'),
            $request->input('robots'),
            $request->input('hreflang'),
            $request->input('og'),
            $request->input('twitter'),
            $request->input('structured_data'),
            $request->input('schema_type'),
            $request->input('sitemap_priority') !== null ? (float) $request->input('sitemap_priority') : null,
            $request->input('sitemap_changefreq'),
            $request->has('is_active') ? $request->boolean('is_active') : null
        );

        $this->updateHandler->handle(new UpdateSeoCommand($id, $dto));

        return redirect()->route(config('seo.route_name_prefix', 'admin.seo.') . 'index')
            ->with('success', __('seo::seo.updated_success'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->authorize('delete', EloquentSeoMeta::class);

        $this->deleteHandler->handle(new DeleteSeoCommand($id));

        return redirect()->route(config('seo.route_name_prefix', 'admin.seo.') . 'index')
            ->with('success', __('seo::seo.deleted_success'));
    }
}

