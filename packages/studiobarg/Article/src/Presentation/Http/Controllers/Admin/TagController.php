<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Studiobarg\Article\Presentation\Http\Requests\QuickStoreTagRequest;

class TagController extends BaseController
{
    public function __construct(
        private readonly ArticleTagProviderInterface $tagProvider
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeTagAbility('viewAny');

        $locale = (string) (app()->getLocale() ?: 'fa');
        $tags = $this->tagProvider->paginateTags($locale, $request->input('q'), 20);

        return view('article::admin.tags.index', compact('tags'));
    }

    public function create(): View
    {
        $this->authorizeTagAbility('create');

        return view('article::admin.tags.create');
    }

    public function quickStore(QuickStoreTagRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $nameFa = trim((string) $validated['name_fa']);
        $nameEn = !empty($validated['name_en']) ? trim((string) $validated['name_en']) : null;

        $translations = [
            'fa' => [
                'name' => $nameFa,
            ],
        ];

        if ($nameEn !== null && $nameEn !== '') {
            $translations['en'] = [
                'name' => $nameEn,
            ];
        }

        $tagId = $this->tagProvider->createTag($translations);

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

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeTagAbility('create');

        $validated = $request->validate([
            'name'    => 'required|string|max:191',
            'en_name' => 'nullable|string|max:191',
            'slug'    => 'nullable|string|max:191',
            'en_slug' => 'nullable|string|max:191',
        ]);

        $locale = (string) (app()->getLocale() ?: 'fa');
        $translations = [
            $locale => [
                'name' => $validated['name'],
                'slug' => $validated['slug'] ?? null,
            ],
        ];

        if (!empty($validated['en_name']) || !empty($validated['en_slug'])) {
            $translations['en'] = [
                'name' => $validated['en_name'] ?? $validated['name'],
                'slug' => $validated['en_slug'] ?? null,
            ];
        }

        $this->tagProvider->createTag($translations);

        return redirect()->route('admin.articles.tags.index')->with('success', 'برچسب با موفقیت ایجاد شد.');
    }

    public function edit(mixed $tag): View
    {
        $this->authorizeTagAbility('update');

        $tagModel = is_object($tag) ? $tag : $this->tagProvider->findTagModelById((string) $tag);
        if (!$tagModel) {
            abort(404);
        }

        $enTranslation = method_exists($tagModel, 'translationForLocale')
            ? $tagModel->translationForLocale('en')
            : null;

        return view('article::admin.tags.edit', [
            'tag'           => $tagModel,
            'enTranslation' => $enTranslation,
        ]);
    }

    public function update(Request $request, mixed $tag): RedirectResponse
    {
        $this->authorizeTagAbility('update');

        $tagId = is_object($tag) ? (string) ($tag->id ?? $tag->getKey()) : (string) $tag;

        $validated = $request->validate([
            'name'    => 'required|string|max:191',
            'en_name' => 'nullable|string|max:191',
            'slug'    => 'nullable|string|max:191',
            'en_slug' => 'nullable|string|max:191',
        ]);

        $locale = (string) (app()->getLocale() ?: 'fa');
        $translations = [
            $locale => [
                'name' => $validated['name'],
                'slug' => $validated['slug'] ?? null,
            ],
        ];

        if (!empty($validated['en_name']) || !empty($validated['en_slug'])) {
            $translations['en'] = [
                'name' => $validated['en_name'] ?? $validated['name'],
                'slug' => $validated['en_slug'] ?? null,
            ];
        }

        $this->tagProvider->updateTag($tagId, $translations);

        return redirect()->route('admin.articles.tags.index')->with('success', 'برچسب با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(mixed $tag): RedirectResponse
    {
        $this->authorizeTagAbility('delete');

        $tagId = is_object($tag) ? (string) ($tag->id ?? $tag->getKey()) : (string) $tag;

        $this->tagProvider->deleteTag($tagId);

        return redirect()->route('admin.articles.tags.index')->with('success', 'برچسب با موفقیت حذف شد.');
    }

    private function authorizeTagAbility(string $ability): void
    {
        if (class_exists(\Studiobarg\Tag\Infrastructure\Models\TagModel::class)) {
            $this->authorize($ability, \Studiobarg\Tag\Infrastructure\Models\TagModel::class);
            return;
        }

        $this->authorize($ability, \Studiobarg\Article\Infrastructure\Models\ArticleModel::class);
    }
}
