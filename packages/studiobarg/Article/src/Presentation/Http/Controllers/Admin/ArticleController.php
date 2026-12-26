<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Admin;

use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Studiobarg\Article\Presentation\Support\ArticleEditorRecovery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Studiobarg\Article\Application\Services\ArticleSlugService;
use Studiobarg\Article\Application\Services\ArticleLifecycle;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Application\Services\EditorJsSanitizer;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\DeleteArticleCommand;
use Studiobarg\Article\Application\Commands\ForceDeleteArticleCommand;
use Studiobarg\Article\Application\Commands\RestoreArticleCommand;
use Studiobarg\Article\Application\Commands\ToggleArticleStatusCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleStatusCommand;
use Studiobarg\Article\Application\Handlers\DeleteArticleHandler;
use Studiobarg\Article\Application\Handlers\ForceDeleteArticleHandler;
use Studiobarg\Article\Application\Handlers\GetArticleDetailHandler;
use Studiobarg\Article\Application\Handlers\ListArticlesHandler;
use Studiobarg\Article\Application\Handlers\RestoreArticleHandler;
use Studiobarg\Article\Application\Handlers\ToggleArticleStatusHandler;
use Studiobarg\Article\Application\Handlers\UpdateArticleHandler;
use Studiobarg\Article\Application\Handlers\UpdateArticleStatusHandler;
use Studiobarg\Article\Application\Queries\GetArticleDetailQuery;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Presentation\Http\Requests\ForceDeleteArticleRequest;
use Studiobarg\Article\Presentation\Http\Requests\StoreArticleRequest;
use Studiobarg\Article\Presentation\Http\Requests\UpdateArticleRequest;
use Studiobarg\Article\Presentation\Adapters\PaginatorAdapter;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

class ArticleController extends BaseController
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private UpdateArticleHandler $updateHandler,
        private DeleteArticleHandler $deleteHandler,
        private RestoreArticleHandler $restoreHandler,
        private ForceDeleteArticleHandler $forceDeleteHandler,
        private ToggleArticleStatusHandler $toggleStatusHandler,
        private UpdateArticleStatusHandler $updateStatusHandler,
        private GetArticleDetailHandler $getDetailHandler,
        private ListArticlesHandler $listHandler,
        private ContextCategoryQueryInterface $categoryQuery,
        private ArticleSlugService $slugService,
        private ArticleCacheManager $cacheManager,
        private ?\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $tagProvider = null,
    ) {}

    private function getTagProvider(): \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface
    {
        return $this->tagProvider ?? app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ArticleModel::class);

        $authorIds = is_array($request->input('author_ids')) ? $request->input('author_ids') : null;
        $user = $request->user();
        if ($user !== null && ! $this->canManageAllArticles($user)) {
            // Authors without global article management only see their own articles
            $authorIds = [(string) $user->getAuthIdentifier()];
        }

        $query = ListArticlesQuery::withFilters(
            search: $request->string('q')->toString() ?: null,
            categoryIds: is_array($request->input('category_ids')) ? $request->input('category_ids') : null,
            authorIds: $authorIds,
            status: $request->validate(['status' => 'nullable|in:draft,pending,scheduled,published,rejected,archived,0,1'])['status'] ?? null,
            perPage: (int) $request->input('per_page', 20)
        );

        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);
        $categories = $this->getCategoriesForSelect();
        $authors = $this->getAuthorsForSelect();

        return view('article::admin.article.index', compact('articles', 'categories', 'authors'));
    }

    public function create(): View
    {
        $this->authorize('create', ArticleModel::class);

        $categories = $this->getCategoriesForSelect();
        $authors = $this->getAuthorsForSelect();
        $contentLinkOptions = app(ArticleContentLinks::class)->editorOptions();
        $allTags = $this->getAllTagsForSelect();
        $allTagsFa = $allTags;
        $allTagsEn = $allTags;
        $selectedTagsFa = collect([]);
        $selectedTagsEn = collect([]);
        $selectedTags = collect([]);

        return view('article::admin.article.create', compact(
            'categories', 'authors', 'contentLinkOptions',
            'allTags', 'allTagsFa', 'allTagsEn', 'selectedTagsFa', 'selectedTagsEn', 'selectedTags'
        ));
    }

    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Handle media upload
/*        if ($request->hasFile('featured_image')) {
            $media = $this->mediaService->upload($request->file('featured_image'));
            $validated['featured_image_id'] = $media->id;
            unset($validated['featured_image']);
        }*/

        // Set author
        $validated['author_id'] = auth()->id();

        // Dispatch command
        $command = CreateArticleCommand::fromRequest($request);
        $article = $this->commandBus->dispatch($command);

        // Attach selected media or uploaded featured image
        $articleModel = ArticleModel::find($article->id);
        if ($articleModel) {
            $this->syncFeaturedImage($articleModel, $request->input('featured_image_id'), $request->file('featured_image'));
            // Invalidate cache after media sync (MediaModel::saved does not
            // trigger ArticleModel observer, so stale cached images would persist otherwise).
            $this->cacheManager->invalidateArticle($article->id);
        }

        // Global Sync: Always sync localized slugs to central slugs table via ArticleSlugService
        $this->slugService->syncSlugs((string) $article->id, $validated['translations'] ?? []);

        return redirect()->route('admin.articles.show', $article->id)
            ->with('article_editor_receipt', ArticleEditorRecovery::receipt($request, 'create'));
    }

    public function show(ArticleModel $article): View
    {
        $this->authorize('view', $article);

        $query = GetArticleDetailQuery::byId((string) $article->id);
        $articleDetail = $this->getDetailHandler->handle($query);

        if ($articleDetail === null) {
            abort(404);
        }

        $categories = $this->getCategoriesForSelect();
        return view('article::admin.article.show', compact('articleDetail', 'categories'));
    }

    public function edit(ArticleModel $article): View
    {
        $this->authorize('editContent', $article);
        abort_unless(in_array($article->status, ['draft', 'rejected', 'published'], true), 403);

        $query = GetArticleDetailQuery::byId((string) $article->id);
        $articleDetail = $this->getDetailHandler->handle($query);

        if ($articleDetail === null) {
            abort(404);
        }

        // Eager-load translations and SEO metas so the view can access title, body_delta, and SEO data
        $article->load(['translations', 'seoMetas']);

        $categories   = $this->getCategoriesForSelect();
        $authors      = $this->getAuthorsForSelect();
        $contentLinkOptions = app(ArticleContentLinks::class)->editorOptions((string) $article->id);
        $translationFa = $article->translationForLocale('fa');
        $translationEn = $article->translationForLocale('en');

        // Unified bilingual tags
        $articleTags    = $articleDetail->article->tags ?? [];
        $allTags        = $this->getAllTagsForSelect();
        $selectedTags   = $this->getSelectedTagsForArticle($articleTags);
        $allTagsFa      = $allTags;
        $allTagsEn      = $allTags;
        $selectedTagsFa = $selectedTags;
        $selectedTagsEn = $selectedTags;

        // SEO data for locales
        $seoFa = $article->seoMetaForLocale('fa');
        $seoEn = $article->seoMetaForLocale('en');
        $faqs = app(ArticleFaqs::class);
        $faqItemsByLocale = [
            'fa' => $faqs->items((string) $article->id, 'fa'),
            'en' => $faqs->items((string) $article->id, 'en'),
        ];

        return view('article::admin.article.edit', compact(
            'article', 'articleDetail',
            'categories', 'authors', 'contentLinkOptions',
            'translationFa', 'translationEn',
            'allTags', 'selectedTags', 'allTagsFa', 'allTagsEn', 'selectedTagsFa', 'selectedTagsEn',
            'seoFa', 'seoEn', 'faqItemsByLocale'
        ));
    }

    public function update(UpdateArticleRequest $request, ArticleModel $article): RedirectResponse
    {
        $this->authorize('editContent', $article);

        try {
            $validated = $request->validated();

            // Extract translations payload (bidirectionally normalized by UpdateArticleRequest)
            $translations = $validated['translations'] ?? [];

            $bodyDelta   = $this->decodeAndSanitizeDelta($validated['body_delta'] ?? null);
            $bodyDeltaEn = $this->decodeAndSanitizeDelta($validated['body_delta_en'] ?? null);

            $faOverrides = array_filter($translations['fa'] ?? [], static fn ($value) => $value !== null && $value !== '');
            $enOverrides = array_filter($translations['en'] ?? [], static fn ($value) => $value !== null && $value !== '');

            // Ensure FA translation data structure
            $translations['fa'] = array_merge([
                'title'            => $validated['title'] ?? '',
                'slug'             => $validated['slug'] ?? null,
                'body_html'        => $validated['body'] ?? '',
                'body_delta'       => $bodyDelta,
                'excerpt'          => $validated['excerpt'] ?? null,
                'meta_title'       => !empty($validated['seo_meta_title']) ? $validated['seo_meta_title'] : null,
                'meta_description' => !empty($validated['seo_meta_description']) ? $validated['seo_meta_description'] : null,
            ], $faOverrides);

            $hasEnContent = !empty($validated['title_en'])
                || !empty($validated['slug_en'])
                || !empty($validated['body_html_en'])
                || !empty($validated['excerpt_en'])
                || ($bodyDeltaEn !== null && !empty($bodyDeltaEn['blocks']))
                || !empty($validated['seo_title_en'])
                || !empty($validated['seo_description_en'])
                || $enOverrides !== [];

            if ($hasEnContent) {
                $translations['en'] = array_merge([
                    'title'            => $validated['title_en'] ?? '',
                    'slug'             => $validated['slug_en'] ?? null,
                    'body_html'        => $validated['body_html_en'] ?? null,
                    'body_delta'       => $bodyDeltaEn,
                    'excerpt'          => $validated['excerpt_en'] ?? null,
                    'meta_title'       => !empty($validated['seo_title_en']) ? $validated['seo_title_en'] : null,
                    'meta_description' => !empty($validated['seo_description_en']) ? $validated['seo_description_en'] : null,
                ], $enOverrides);
            } else {
                unset($translations['en']);
            }

            $validated['translations'] = $translations;

            $command = UpdateArticleCommand::fromRequest(
                request: $request,
                id: $article->id,
                translationsOverride: $validated['translations'],
            );
            $updated = $this->updateHandler->handle($command);

            // Sync localized slugs directly into central slugs table via ArticleSlugService
            $this->slugService->syncSlugs((string) $updated->id, $validated['translations'], $article->getMorphClass());

            // --- Featured image via Spatie ---
            $this->syncFeaturedImage($article, $request->input('featured_image_id'), $request->file('featured_image'));

            if ($request->hasFile('banner')) {
                $article->clearMediaCollection('banner');
                $article->addMediaFromRequest('banner')
                    ->toMediaCollection('banner');
            }

            // Invalidate article cache explicitly after media sync (MediaModel::saved does not
            // trigger ArticleModel observer, so stale cached images would persist otherwise).
            $this->cacheManager->invalidateArticle(
                $updated->id,
                array_filter([
                    $article->getSlugForLocale('fa'),
                    $article->getSlugForLocale('en'),
                ])
            );

            return redirect()->route('admin.articles.show', $updated->id)
                ->with('success', 'مقاله با موفقیت ویرایش شد.')
                ->with('article_editor_receipt', ArticleEditorRecovery::receipt($request, 'edit:' . $article->id));

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'خطا در ویرایش مقاله: ' . $e->getMessage());
        }
    }

    public function destroy(ArticleModel $article): RedirectResponse
    {
        $this->authorize('delete', $article);

        try {
            $command = new DeleteArticleCommand($article->id);
            $this->deleteHandler->handle($command);

            return redirect()->route('admin.articles.index')
                ->with('success', 'مقاله به سطل زباله منتقل شد.');
        } catch (\Exception $e) {
            return redirect()->route('admin.articles.index')
                ->with('error', 'خطا در حذف مقاله: ' . $e->getMessage());
        }
    }

    public function trash(): View
    {
        $this->authorize('restore', ArticleModel::class);

        $query = ListArticlesQuery::trashed(15);
        $result = $this->listHandler->handle($query);
        $articles = PaginatorAdapter::toLaravelPaginator($result);

        return view('article::admin.article.trash', compact('articles'));
    }

    public function restore(string $id): RedirectResponse
    {
        $article = ArticleModel::withTrashed()->find($id);
        $this->authorize('restore', $article ?? ArticleModel::class);

        try {
            $command = new RestoreArticleCommand($id);
            $this->restoreHandler->handle($command);

            return redirect()->route('admin.articles.trash')
                ->with('success', 'مقاله با موفقیت بازگردانی شد.');
        } catch (\Exception $e) {
            return redirect()->route('admin.articles.trash')
                ->with('error', 'خطا در بازگردانی مقاله: ' . $e->getMessage());
        }
    }

    public function forceDelete(ForceDeleteArticleRequest $request, string $id): RedirectResponse
    {
        try {
            $command = new ForceDeleteArticleCommand($id);
            $deleted = $this->forceDeleteHandler->handle($command);

            if (!$deleted) {
                return redirect()->route('admin.articles.trash')
                    ->with('error', 'مقاله مورد نظر یافت نشد.');
            }

            return redirect()->route('admin.articles.trash')
                ->with('success', 'مقاله برای همیشه حذف شد.');
        } catch (\Exception $e) {
            return redirect()->route('admin.articles.trash')
                ->with('error', 'خطا در حذف کامل مقاله: ' . $e->getMessage());
        }
    }

    public function toggleStatus(ArticleModel $article, ArticleLifecycle $lifecycle): RedirectResponse
    {
        $action = $article->status === 'published' ? 'return_to_draft' : 'publish';
        $lifecycle->transition((string) $article->id, $action, request()->user());

        return back()->with('success', 'وضعیت مقاله تغییر یافت.');
    }

    public function updateStatus(Request $request, ArticleModel $article, ArticleLifecycle $lifecycle): RedirectResponse
    {
        $request->validate(['status' => 'required|in:draft,published']);
        $lifecycle->transition((string) $article->id, $request->status === 'published' ? 'publish' : 'return_to_draft', $request->user());

        return back()->with('success', 'وضعیت مقاله تغییر یافت.');
    }

    private function getCategoriesForSelect(): \Illuminate\Support\Collection
    {
        return $this->categoryQuery->getByContext('Blog', app()->getLocale());
    }


    private function getAuthorsForSelect()
    {
        if (class_exists(User::class)) {
            return User::query()
                ->select('id', 'name')
                ->orderBy('name')
                ->get();
        }

        return collect([]);
    }

    /** @return \Illuminate\Support\Collection */
    /**
     * Upsert fa and en rows in article_translations. Unique by (article_id, locale).
     * Slugs are managed centrally by the SEO and Slug modules, so slug is omitted here.
     */
    private function upsertArticleTranslations(string $articleId, array $validated): void
    {
        if (!Schema::hasTable('article_translations')) {
            return;
        }

        $baseTitle = $validated['translations']['fa']['title']
            ?? ($validated['title'] ?? '');
        $baseExcerpt = $validated['translations']['fa']['excerpt']
            ?? ($validated['excerpt'] ?? null);
        $baseBodyHtml = $validated['translations']['fa']['body_html']
            ?? ($validated['body'] ?? '');
        $faBodyDelta = $this->parseBodyDelta($validated['translations']['fa']['body_delta'] ?? ($validated['body_delta'] ?? null));

        $now = now();

        $faRow = [
            'id' => (string) Str::uuid(),
            'article_id' => $articleId,
            'locale' => 'fa',
            'title' => $baseTitle,
            'excerpt' => $baseExcerpt,
            'body_html' => $baseBodyHtml,
            'body_delta' => $faBodyDelta,
            'translation_provider' => 'manual',
            'translation_status' => 'ready',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $enTitle = $validated['translations']['en']['title']
            ?? (!empty($validated['title_en']) ? (string) $validated['title_en'] : $baseTitle);
        $enExcerpt = $validated['translations']['en']['excerpt']
            ?? (isset($validated['excerpt_en']) ? (string) $validated['excerpt_en'] : $baseExcerpt);
        $enBodyHtml = $validated['translations']['en']['body_html']
            ?? (!empty($validated['body_html_en']) ? trim((string) $validated['body_html_en']) : $baseBodyHtml);
        $enBodyDelta = $this->parseBodyDelta($validated['translations']['en']['body_delta'] ?? ($validated['body_delta_en'] ?? null));

        $enRow = [
            'id' => (string) Str::uuid(),
            'article_id' => $articleId,
            'locale' => 'en',
            'title' => $enTitle,
            'excerpt' => $enExcerpt,
            'body_html' => $enBodyHtml,
            'body_delta' => $enBodyDelta,
            'translation_provider' => 'manual',
            'translation_status' => 'ready',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table('article_translations')->upsert(
            [$faRow, $enRow],
            ['article_id', 'locale'],
            ['title', 'excerpt', 'body_html', 'body_delta', 'translation_provider', 'translation_status', 'updated_at']
        );
    }

    /**
     * Parse body_delta from request (JSON string or array) for safe storage in article_translations.body_delta.
     * Returns JSON-encoded array for DB, or null when empty/invalid (backward compat).
     */
    private function parseBodyDelta(mixed $bodyDelta): ?string
    {
        if ($bodyDelta === null || $bodyDelta === '') {
            return null;
        }
        $sanitizer = app(\Studiobarg\Article\Application\Services\EditorJsSanitizer::class);

        if (is_array($bodyDelta)) {
            $cleaned = isset($bodyDelta['blocks']) ? $sanitizer->sanitize($bodyDelta) : $bodyDelta;
            return json_encode($cleaned, JSON_UNESCAPED_UNICODE);
        }
        $raw = trim((string) $bodyDelta);
        if ($raw === '' || $raw === 'null') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== \JSON_ERROR_NONE || !is_array($decoded)) {
            return null;
        }
        $cleaned = isset($decoded['blocks']) ? $sanitizer->sanitize($decoded) : $decoded;
        return json_encode($cleaned, JSON_UNESCAPED_UNICODE);
    }

    private function parseBodyDeltaEn(mixed $bodyDeltaEn): ?string
    {
        return $this->parseBodyDelta($bodyDeltaEn);
    }

    private function processFileUploads($request, array $data): array
    {
        if ($request->hasFile('featured_image')) {
            $data['thumbnail'] = $request->file('featured_image')->store('articles', 'public');
        }

        if ($request->hasFile('banner')) {
            $data['banner'] = $request->file('banner')->store('articles', 'public');
        }

        if ($request->hasFile('gallery')) {
            $gallery = [];
            foreach ($request->file('gallery') as $file) {
                $gallery[] = $file->store('articles/gallery', 'public');
            }
            $data['gallery'] = $gallery;
        }

        return $data;
    }

    /**
     * Upload image for rich text editor (supports both TinyMCE and CKEditor)
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $this->authorize('create', ArticleModel::class);

        $request->validate([
            'upload' => 'required_without:file|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // CKEditor uses 'upload'
            'file' => 'required_without:upload|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // TinyMCE uses 'file'
        ]);

        try {
            // Support both CKEditor (upload) and TinyMCE (file)
            $file = $request->file('upload') ?? $request->file('file');

            if (!$file) {
                return response()->json([
                    'error' => ['message' => 'No file provided']
                ], 400);
            }

            /** @var \Studiobarg\Article\Domain\Contracts\ArticleMediaResolverInterface $mediaResolver */
            $mediaResolver = app(\Studiobarg\Article\Domain\Contracts\ArticleMediaResolverInterface::class);
            $stored = $mediaResolver->storeImageAsWebp($file, 'articles/content');

            return response()->json([
                'url'      => $stored['url'],
                'location' => $stored['url'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => ['message' => 'Failed to upload image: ' . $e->getMessage()]
            ], 500);
        }
    }

    /**
     * Synchronize featured image with Article model and guarantee physical asset persistence.
     */
    private function syncFeaturedImage(ArticleModel $article, ?string $mediaId, mixed $uploadedFile = null): void
    {
        if ($uploadedFile) {
            $article->clearMediaCollection('thumbnail');
            $article->addMediaFromRequest('featured_image')
                ->toMediaCollection('thumbnail');
            $article->unsetRelation('media');
            return;
        }

        if (!empty($mediaId)) {
            $media = MediaModel::find($mediaId);
            if (!$media) {
                return;
            }

            $pathGenerator = new ModulesPathGenerator();
            $oldPath = $pathGenerator->getPath($media);
            $oldConversionsPath = $pathGenerator->getPathForConversions($media);

            // Detach/delete other existing thumbnails for this article
            $article->media()
                ->where('collection_name', 'thumbnail')
                ->where('id', '!=', $media->id)
                ->delete();

            // Associate media with article
            $media->model_type = $article->getMorphClass();
            $media->model_id = (string) $article->id;
            $media->collection_name = 'thumbnail';
            $media->save();

            $article->unsetRelation('media');

            $newPath = $pathGenerator->getPath($media);
            $newConversionsPath = $pathGenerator->getPathForConversions($media);

            // If storage directory path changed (e.g. from modules/user/1/ to modules/article/{id}/),
            // physically copy the master and derived files across to satisfy Spatie URL resolution.
            if ($oldPath !== $newPath) {
                $disk = Storage::disk($media->disk);
                $baseName = pathinfo($media->file_name, PATHINFO_FILENAME);

                // Copy original and next-gen files (.webp, .avif)
                $candidates = [
                    $media->file_name,
                    $baseName . '.webp',
                    $baseName . '.avif',
                ];
                foreach ($candidates as $filename) {
                    $from = $oldPath . $filename;
                    $to   = $newPath . $filename;
                    if ($disk->exists($from)) {
                        $disk->makeDirectory($newPath);
                        $disk->copy($from, $to);
                    }
                }

                // Copy conversions (e.g. thumb, preview)
                if ($disk->exists($oldConversionsPath)) {
                    $conversionFiles = $disk->files($oldConversionsPath);
                    foreach ($conversionFiles as $convFile) {
                        $filename = basename($convFile);
                        if (str_starts_with($filename, $baseName)) {
                            $disk->makeDirectory($newConversionsPath);
                            $disk->copy($convFile, $newConversionsPath . $filename);
                        }
                    }
                }
            }

            // Ensure conversions exist for target model collection
            if (str_starts_with($media->mime_type ?? '', 'image/')) {
                try {
                    app(\Spatie\MediaLibrary\Conversions\FileManipulator::class)->createDerivedFiles($media);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Failed to generate conversions for article media {$media->id}: " . $e->getMessage());
                }
            }
        } elseif (request()->has('featured_image_id') && empty($mediaId)) {
            // User explicitly cleared the featured image
            $article->clearMediaCollection('thumbnail');
            $article->unsetRelation('media');
        }
    }

    private function decodeAndSanitizeDelta(mixed $raw): ?array
    {
        if (is_string($raw)) {
            if (trim($raw) === '') {
                return null;
            }
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : null;
        }

        if (!is_array($raw)) {
            return null;
        }

        return app(EditorJsSanitizer::class)->sanitize($raw);
    }

    private function canManageAllArticles(\Illuminate\Contracts\Auth\Authenticatable $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole((string) config('role-permission.super_admin_role', 'super admin'))) {
            return true;
        }

        if (method_exists($user, 'hasPermissionTo')) {
            foreach ((array) config('article.permissions.manage', ['manage articles', 'manage content']) as $permission) {
                try {
                    if ($user->hasPermissionTo((string) $permission)) {
                        return true;
                    }
                } catch (\Throwable) {
                }
            }
        }

        return false;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function getAllTagsForSelect(): \Illuminate\Support\Collection
    {
        return collect($this->getTagProvider()->getAllTagsForSelect())->map(fn($t) => (object) $t);
    }

    /**
     * @param array<int, string> $tagIds
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function getSelectedTagsForArticle(array $tagIds): \Illuminate\Support\Collection
    {
        return collect($this->getTagProvider()->getSelectedTagsForArticle($tagIds))->map(fn($t) => (object) $t);
    }
}
