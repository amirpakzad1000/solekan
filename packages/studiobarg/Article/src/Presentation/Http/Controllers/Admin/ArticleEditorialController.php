<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Application\Services\ArticleLiveEdits;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Studiobarg\Article\Presentation\Support\ArticleEditorRecovery;

final class ArticleEditorialController extends BaseController
{
    public function faqs(ArticleModel $article, string $locale, ArticleFaqs $faqs): View
    {
        $this->authorize('update', $article);
        abort_unless(in_array($locale, ['fa', 'en'], true) && in_array($article->status, ['draft', 'rejected'], true), 404);
        $translation = $article->translations()->where('locale', $locale)->firstOrFail();
        $faqItems = $faqs->items((string) $article->id, $locale);
        return view('article::admin.article.editorial.faqs', compact('article', 'locale', 'translation', 'faqItems'));
    }

    public function saveFaqs(Request $request, ArticleModel $article, string $locale, ArticleFaqs $faqs): RedirectResponse
    {
        $this->authorize('update', $article);
        $data = $request->validate(ArticleFaqs::rules());
        $faqs->saveDraft((string) $article->id, $locale, $data['faqs'] ?? [], $request->user());
        return back()->with('success', 'سوالات متداول ذخیره شدند.');
    }

    public function live(Request $request, ArticleModel $article, string $locale, ArticleLiveEdits $edits): View
    {
        $this->authorize('update', $article);
        $data = $edits->open($article, $locale, $request->user());
        return view('article::admin.article.editorial.live', $data + compact('article', 'locale'));
    }

    public function saveLive(Request $request, ArticleModel $article, string $locale, ArticleLiveEdits $edits): RedirectResponse
    {
        $this->authorize('update', $article);
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'edit_id' => 'nullable|uuid',
            'source_hash' => 'required|string|size:64',
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string|max:1000',
            'body' => 'nullable|string|max:2000000',
            'body_delta' => 'nullable|string|max:2000000',
        ] + ArticleFaqs::rules());
        $edits->save((string) $article->id, $locale, (int) $data['version'], $data['edit_id'] ?? null, $data['source_hash'], $data, $request->user());

        return redirect()->route('admin.articles.editorial.live', [$article->id, $locale])->with('success', 'نسخه جدید ذخیره شد؛ نسخه عمومی هنوز تغییر نکرده است.')
            ->with('article_editor_receipt', ArticleEditorRecovery::receipt($request, 'live:' . $article->id . ':' . $locale));
    }

    public function transition(Request $request, ArticleModel $article, string $locale, ArticleLiveEdits $edits): RedirectResponse
    {
        $this->authorize('update', $article);
        $data = $request->validate([
            'version' => 'required|integer|min:1',
            'edit_id' => 'required|uuid',
            'action' => ['required', Rule::in(['submit', 'withdraw', 'approve', 'reject', 'discard'])],
            'note' => 'nullable|required_if:action,reject|string|max:2000',
        ]);
        $edits->transition((string) $article->id, $locale, (int) $data['version'], $data['edit_id'], $data['action'], $data['note'] ?? null, $request->user());

        return redirect()->route('admin.articles.workflow.show', $article->id)->with('success', 'وضعیت نسخه جدید تغییر کرد.');
    }
}
