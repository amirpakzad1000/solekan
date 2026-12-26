<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Studiobarg\Article\Application\Services\ArticleLifecycle;
use Studiobarg\Article\Application\Services\ArticleRevisionHistory;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleLiveEditModel;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;

final class ArticleWorkflowController extends BaseController
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ArticleModel::class);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(ArticleLifecycle::LABELS))],
            'live_review' => ['nullable', 'in:1'],
        ]);
        $scope = ArticleModel::query();
        if (!$request->user()->can('viewAll', ArticleModel::class)) {
            $scope->where('author_id', $request->user()->getAuthIdentifier());
        }
        $counts = (clone $scope)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $liveReviewCount = (clone $scope)->whereHas('liveEdits', fn ($q) => $q->where('status', 'pending'))->count();
        $articles = $scope->with(['translations' => fn ($q) => $q->where('locale', 'fa')])
            ->withCount(['liveEdits as live_review_count' => fn ($q) => $q->where('status', 'pending')])
            ->when($filters['live_review'] ?? null, fn ($q) => $q->whereHas('liveEdits', fn ($edits) => $edits->where('status', 'pending')))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('updated_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('article::admin.article.workflow.index', ['articles' => $articles, 'counts' => $counts, 'labels' => ArticleLifecycle::LABELS, 'liveReviewCount' => $liveReviewCount]);
    }

    public function show(Request $request, ArticleModel $article, ArticleLifecycle $lifecycle): View
    {
        $this->authorize('view', $article);
        $article->load('translations');
        $revisions = $article->revisions()->with('creator')->orderByDesc('id')->paginate(15);
        $actions = $lifecycle->actions($article, $request->user());

        $liveEdits = ArticleLiveEditModel::query()->where('article_id', $article->id)->get()->keyBy('locale');
        $seoStates = app(ArticleSeoStateQuery::class)->forArticle($article, false);

        return view('article::admin.article.workflow.show', ['article' => $article, 'revisions' => $revisions, 'actions' => $actions, 'labels' => ArticleLifecycle::LABELS, 'liveEdits' => $liveEdits, 'seoStates' => $seoStates]);
    }

    public function transition(Request $request, ArticleModel $article, ArticleLifecycle $lifecycle): RedirectResponse
    {
        $this->authorize('update', $article);
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(ArticleLifecycle::ACTIONS))],
            'note' => ['nullable', 'required_if:action,reject', 'string', 'max:2000'],
            'scheduled_at' => ['nullable', 'required_if:action,schedule', 'date', 'after:now'],
        ]);
        $date = isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at'], config('app.timezone')) : null;
        $lifecycle->transition((string) $article->id, $data['action'], $request->user(), $data['note'] ?? null, $date);

        return redirect()->route('admin.articles.workflow.show', $article->id)->with('success', 'گردش کار مقاله به‌روز شد.');
    }

    public function translation(Request $request, ArticleModel $article, ArticleLifecycle $lifecycle): RedirectResponse
    {
        $this->authorize('update', $article);
        $data = $request->validate([
            'locale' => ['required', Rule::in(['fa', 'en'])],
            'translation_status' => ['required', Rule::in(['ready', 'needs_review'])],
        ]);
        $lifecycle->reviewTranslation((string) $article->id, $data['locale'], $data['translation_status'], $request->user());

        return back()->with('success', 'وضعیت ترجمه ذخیره شد.');
    }

    public function restore(Request $request, ArticleModel $article, string $revision, ArticleRevisionHistory $history): RedirectResponse
    {
        $this->authorize('update', $article);
        $history->restore((string) $article->id, $revision, $request->user());

        return redirect()->route('admin.articles.workflow.show', $article->id)->with('success', 'نسخه بازیابی شد و نیازمند بازبینی است.');
    }
}
