<?php

declare(strict_types=1);

namespace Studiobarg\Category\Presentation\Http\Controllers\Admin;

use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\Category\Application\DTOs\CreateCategoryDTO;
use Studiobarg\Category\Application\DTOs\UpdateCategoryDTO;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Application\Queries\GetAllCategoriesQuery;
use Studiobarg\Category\Application\QueryHandlers\GetAllCategoriesQueryHandler;
use Studiobarg\Category\Application\UseCases\CreateCategoryUseCase;
use Studiobarg\Category\Application\UseCases\DeleteCategoryUseCase;
use Studiobarg\Category\Application\UseCases\UpdateCategoryUseCase;
use Studiobarg\Category\Application\ViewModels\CategoryViewModel;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\Exceptions\CategoryHierarchyException;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Category\Presentation\Http\Requests\StoreCategoryRequest;
use Studiobarg\Category\Presentation\Http\Requests\UpdateCategoryRequest;

final class CategoryController extends Controller
{
    public function __construct(
        private readonly CreateCategoryUseCase $createUseCase,
        private readonly UpdateCategoryUseCase $updateUseCase,
        private readonly DeleteCategoryUseCase $deleteUseCase,
        private readonly GetAllCategoriesQueryHandler $getAllHandler,
        private readonly CategoryContextRegistryInterface $contextRegistry,
        private readonly CategoryQueryRepositoryInterface $queryRepository,
        private readonly CategorySlugPortInterface $slugPort,
        private readonly CategorySeoPortInterface $seoPort,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', EloquentCategory::class);

        $context = $this->resolveContextFromRequest($request);

        $categories = $this->getAllHandler->handle(
            $this->buildGetAllQuery($context)
        );

        return view('Category::admin.category.index', [
            'categories' => $categories,
            'context' => $context->getValue(),
            'categoryTypes' => $this->contextRegistry->all(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', EloquentCategory::class);

        $context = $this->resolveContextFromRequest($request);

        $parents = $this->getAllHandler->handle(
            $this->buildGetAllQuery($context)
        );

        return view('Category::admin.category.create', [
            'parentCategories' => $parents,
            'context' => $context->getValue(),
            'seoData' => [],
            'slugPortAvailable' => $this->slugPort->isAvailable(),
            'seoPortAvailable' => $this->seoPort->isAvailable(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', EloquentCategory::class);

        $dto = CreateCategoryDTO::fromArray($request->validated());

        try {
            $this->createUseCase->execute($dto);
        } catch (CategoryHierarchyException $e) {
            return back()->withInput()->withErrors(['parent_id' => __('category::category.validation.' . $e->reason)]);
        }

        return redirect()
            ->route(config('category.route_name_prefix', 'admin.category.') . 'index', ['context' => $dto->context->getValue()])
            ->with('success', __('category::category.created_msg'));
    }

    public function edit(string $category): View
    {
        $model = EloquentCategory::query()->findOrFail($category);
        Gate::authorize('update', $model);

        $categoryData = $this->queryRepository->findForEdit($category);
        if ($categoryData === null) {
            abort(404);
        }

        $contextString = (string) ($categoryData['type'] ?? $categoryData['context'] ?? $this->contextRegistry->defaultKey());
        $contextVO = Context::fromString($contextString);

        $allCategories = $this->getAllHandler->handle(
            $this->buildGetAllQuery($contextVO)
        );

        $excludedIds = $this->collectDescendantIds($category, $allCategories);
        $excludedIds[] = $category;

        $parentCategories = $this->filterTreeExcludingIds($allCategories, $excludedIds);
        $seoData = $this->queryRepository->findSeoData($category);

        return view('Category::admin.category.edit', [
            'categoryData' => $categoryData,
            'parentCategories' => $parentCategories,
            'contextString' => $contextString,
            'seoData' => $seoData,
            'slugPortAvailable' => $this->slugPort->isAvailable(),
            'seoPortAvailable' => $this->seoPort->isAvailable(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, string $category): RedirectResponse
    {
        $model = EloquentCategory::query()->findOrFail($category);
        Gate::authorize('update', $model);

        $dto = UpdateCategoryDTO::fromArray($request->validated());
        $context = $this->resolveContextFromRequest($request);

        try {
            $this->updateUseCase->execute(
                id: $category,
                context: $context,
                dto: $dto
            );
        } catch (CategoryHierarchyException $e) {
            return back()->withInput()->withErrors(['parent_id' => __('category::category.validation.' . $e->reason)]);
        } catch (CycleDetectedException $e) {
            return back()
                ->withInput()
                ->withErrors(['parent_id' => __('category::category.validation.cycle_detected')]);
        }

        return redirect()
            ->route(config('category.route_name_prefix', 'admin.category.') . 'index', ['context' => $context->getValue()])
            ->with('success', __('category::category.updated_msg'));
    }

    public function destroy(string $category): RedirectResponse
    {
        $model = EloquentCategory::query()->findOrFail($category);
        Gate::authorize('delete', $model);

        try {
            $this->deleteUseCase->execute($category);
        } catch (DomainException $e) {
            return back()->withErrors(['category' => $e->getMessage()]);
        }

        return back()->with('success', __('category::category.deleted_msg'));
    }

    private function resolveContextFromRequest(Request $request): Context
    {
        $raw = $request->input('type') ?? $request->input('context');
        $normalized = is_string($raw) ? Context::normalize($raw) : $this->contextRegistry->defaultKey();

        if (!$this->contextRegistry->has($normalized)) {
            $normalized = $this->contextRegistry->defaultKey();
        }

        return Context::fromString($normalized);
    }

    private function buildGetAllQuery(Context $context): GetAllCategoriesQuery
    {
        return new GetAllCategoriesQuery(
            context: $context,
            locale: app()->getLocale(),
            tree: true,
            includeInactive: true
        );
    }

    /**
     * Traverse nested CategoryViewModel nodes to collect all descendant IDs of $targetId.
     *
     * @param array<int, CategoryViewModel> $nodes
     * @return list<string>
     */
    private function collectDescendantIds(string $targetId, array $nodes, bool $insideTarget = false): array
    {
        $ids = [];

        foreach ($nodes as $node) {
            $isMatch = $node->id === $targetId;
            if ($insideTarget) {
                $ids[] = $node->id;
            }

            if (!empty($node->children)) {
                $ids = array_merge(
                    $ids,
                    $this->collectDescendantIds($targetId, $node->children, $insideTarget || $isMatch)
                );
            }
        }

        return $ids;
    }

    /**
     * Remove excluded IDs from the nested CategoryViewModel tree.
     *
     * @param array<int, CategoryViewModel> $nodes
     * @param list<string> $excludedIds
     * @return array<int, CategoryViewModel>
     */
    private function filterTreeExcludingIds(array $nodes, array $excludedIds): array
    {
        $filtered = [];

        foreach ($nodes as $node) {
            if (in_array($node->id, $excludedIds, true)) {
                continue;
            }

            $children = !empty($node->children)
                ? $this->filterTreeExcludingIds($node->children, $excludedIds)
                : [];

            $filtered[] = new CategoryViewModel(
                id: $node->id,
                parentId: $node->parentId,
                context: $node->context,
                name: $node->name,
                slug: $node->slug,
                description: $node->description,
                isActive: $node->isActive,
                children: $children,
                childrenCount: $node->childrenCount,
                relatedItemsCount: $node->relatedItemsCount,
                canBeDeleted: $node->canBeDeleted,
            );
        }

        return $filtered;
    }
}
