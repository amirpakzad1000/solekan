<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Presentation\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Application\Commands\UpdateTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Application\Handlers\DeleteTagHandler;
use Studiobarg\Tag\Application\Handlers\UpdateTagHandler;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Models\TagModel;
use Studiobarg\Tag\Infrastructure\Persistence\EloquentTagQueryService;
use Studiobarg\Tag\Presentation\Http\Requests\QuickStoreTagRequest;
use Studiobarg\Tag\Presentation\Http\Requests\StoreTagRequest;
use Studiobarg\Tag\Presentation\Http\Requests\UpdateTagRequest;

final class AdminTagController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, EloquentTagQueryService $queryService): View
    {
        $this->authorize('viewAny', TagModel::class);

        $locale = (string) app()->getLocale();
        $tags = $queryService->paginateForGrid($locale, (int) config('tag.admin_per_page', 25));

        return view('Tag::admin.index', [
            'tags' => $tags,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', TagModel::class);

        return view('Tag::admin.create');
    }

    public function store(StoreTagRequest $request, CreateTagHandler $handler): RedirectResponse
    {
        $this->authorize('create', TagModel::class);

        $command = new CreateTagCommand(
            translations: $request->validated('translations')
        );

        $handler->handle($command);

        return redirect()
            ->route((string) config('tag.route_name_prefix', 'admin.') . 'tags.index')
            ->with('success', __('tag::tag.created_msg'));
    }

    public function quickStore(QuickStoreTagRequest $request, CreateTagHandler $handler): JsonResponse
    {
        $this->authorize('create', TagModel::class);

        $validated = $request->validated();
        $nameFa = trim((string) $validated['name_fa']);
        $nameEn = !empty($validated['name_en']) ? trim((string) $validated['name_en']) : null;

        $translations = [
            'fa' => ['name' => $nameFa],
        ];
        if ($nameEn !== null && $nameEn !== '') {
            $translations['en'] = ['name' => $nameEn];
        }

        $tagId = $handler->handle(new CreateTagCommand($translations));

        $label = ($nameEn !== null && $nameEn !== '')
            ? "{$nameFa} ({$nameEn})"
            : $nameFa;

        return response()->json([
            'id'      => $tagId,
            'label'   => $label,
            'name'    => $nameFa,
            'name_en' => $nameEn,
        ], 201);
    }

    public function edit(string $id, TagRepositoryInterface $repository, TagSlugPortInterface $slugPort): View
    {
        $this->authorize('update', TagModel::class);

        $tagEntity = $repository->findById($id);
        if (!$tagEntity) {
            abort(404);
        }

        return view('Tag::admin.edit', [
            'tag'      => $tagEntity,
            'tagSlugs' => $slugPort->getActiveSlugs($id),
        ]);
    }

    public function update(UpdateTagRequest $request, string $id, UpdateTagHandler $handler): RedirectResponse
    {
        $this->authorize('update', TagModel::class);

        $command = new UpdateTagCommand(
            tagId: $id,
            translations: $request->validated('translations')
        );

        $handler->handle($command);

        return redirect()
            ->route((string) config('tag.route_name_prefix', 'admin.') . 'tags.index')
            ->with('success', __('tag::tag.updated_msg'));
    }

    public function destroy(string $id, DeleteTagHandler $handler): RedirectResponse
    {
        $this->authorize('delete', TagModel::class);

        $handler->handle(new DeleteTagCommand($id));

        return redirect()
            ->route((string) config('tag.route_name_prefix', 'admin.') . 'tags.index')
            ->with('success', __('tag::tag.deleted_msg'));
    }
}
