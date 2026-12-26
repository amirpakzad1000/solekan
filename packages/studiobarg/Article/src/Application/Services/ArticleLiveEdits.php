<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Studiobarg\Article\Domain\Services\ArticleDomainService;
use Studiobarg\Article\Infrastructure\Models\ArticleLiveEditModel;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class ArticleLiveEdits
{
    public function __construct(
        private readonly ArticleFaqs $faqs,
        private readonly ArticleRevisionHistory $history,
        private readonly EditorJsSanitizer $sanitizer,
        private readonly ArticleContentRenderer $renderer,
        private readonly ArticleBodyInspector $inspector,
        private readonly ArticleSeoStateQuery $seo,
        private readonly ArticleDomainService $domainService,
    ) {}

    public function open(ArticleModel $article, string $locale, UserModel $actor): array
    {
        Gate::forUser($actor)->authorize('update', $article);
        abort_unless(in_array($locale, ['fa', 'en'], true), 404);
        $edit = $this->find($article, $locale);
        $article->loadMissing('translations');
        $translation = $article->translationForLocale($locale);
        $state = $this->seo->forArticles(collect([$article]), $locale)[(string) $article->id] ?? null;
        $available = $translation !== null && (bool) $state?->public && filled($state?->selfUrl);
        abort_unless($available || $edit !== null, 404);
        $source = $translation ? $this->source($article, $translation) : [];
        $hash = $this->fingerprint($source);
        return ['edit' => $edit, 'current' => $source, 'snapshot' => $edit?->snapshot ?? $source,
            'sourceHash' => $hash, 'available' => $available,
            'conflict' => $edit !== null && (!$available || !hash_equals($edit->base_hash, $hash))];
    }

    public function save(string $id, string $locale, int $version, ?string $editId, string $sourceHash, array $data, UserModel $actor): void
    {
        DB::transaction(function () use ($id, $locale, $version, $editId, $sourceHash, $data, $actor) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('update', $article);
            $translation = $this->publicTranslation($article, $locale);
            $source = $this->source($article, $translation);
            $edit = $this->find($article, $locale);
            $this->assertVersion($edit, $version, $editId);
            if ($edit && $edit->status !== 'draft') {
                $this->invalid('ابتدا نسخه را از حالت انتظار بررسی خارج کنید.');
            }
            $this->assertBase($edit, $source);
            if (!hash_equals($this->fingerprint($source), $sourceHash)) {
                $this->invalid('نسخه عمومی بعد از باز شدن فرم تغییر کرده است.');
            }

            $raw = $data['body_delta'] ?? null;
            $delta = null;
            if ($raw !== null && $raw !== '') {
                $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
                if (!is_array($decoded) || !isset($decoded['blocks']) || !is_array($decoded['blocks'])) {
                    $this->invalid('ساختار محتوای Editor.js معتبر نیست.');
                }
                $delta = $this->sanitizer->sanitize($decoded);
            }
            $snapshot = [
                'title' => trim(strip_tags($data['title'])),
                'excerpt' => isset($data['excerpt']) ? trim(strip_tags($data['excerpt'])) : null,
                'body_html' => $this->sanitizer->sanitizeHtml((string) ($data['body'] ?? '')),
                'body_delta' => $delta,
                'faqs' => $this->faqs->normalize($data['faqs'] ?? []),
            ];
            if (!filled($snapshot['title'])) {
                $this->invalid('عنوان مقاله الزامی است.');
            }
            $actorId = (string) $actor->getAuthIdentifier();
            $edit ??= new ArticleLiveEditModel(['article_id' => $id, 'locale' => $locale, 'base_hash' => $this->fingerprint($source)]);
            $edit->fill(['snapshot' => $snapshot, 'status' => 'draft', 'version' => $version + 1, 'updated_by' => $actorId, 'submitted_at' => null]);
            $edit->save();
        });
    }

    public function transition(string $id, string $locale, int $version, string $editId, string $action, ?string $note, UserModel $actor): void
    {
        DB::transaction(function () use ($id, $locale, $version, $editId, $action, $note, $actor) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($id);
            $gate = Gate::forUser($actor);
            $gate->authorize('update', $article);
            $edit = $this->find($article, $locale);
            if (!$edit) {
                abort(404);
            }
            $this->assertVersion($edit, $version, $editId);
            $actorId = (string) $actor->getAuthIdentifier();

            // Allow discarding or withdrawing stale work after an article is archived/unpublished.
            if ($action === 'discard' && $edit->status === 'draft') {
                $this->audit($article, $edit, $actorId, 'discard', $note);
                $edit->delete();
                return;
            }
            if ($action === 'withdraw' && $edit->status === 'pending') {
                $edit->update(['status' => 'draft', 'version' => $version + 1, 'submitted_at' => null]);
                $this->audit($article, $edit, $actorId, 'withdraw', $note);
                return;
            }
            if ($action === 'reject') {
                $gate->authorize('publish', $article);
                if ($edit->status !== 'pending' || !filled(trim((string) $note))) {
                    $this->invalid('نسخه باید در انتظار بررسی باشد و دلیل رد ثبت شود.');
                }
                $edit->update(['status' => 'draft', 'version' => $version + 1, 'submitted_at' => null, 'review_note' => $note]);
                $this->audit($article, $edit, $actorId, 'reject', $note);
                return;
            }

            $translation = $this->publicTranslation($article, $locale);
            $source = $this->source($article, $translation);
            if ($action === 'submit' && $edit->status === 'draft') {
                $this->assertBase($edit, $source);
                $this->assertReady($edit, $locale);
                $edit->update(['status' => 'pending', 'version' => $version + 1, 'submitted_at' => now(), 'review_note' => null]);
                $this->audit($article, $edit, $actorId, 'submit', $note);
                return;
            }
            if ($action === 'approve') {
                $gate->authorize('publish', $article);
                if ($edit->status !== 'pending') {
                    $this->invalid('فقط نسخه ارسال‌شده برای بررسی قابل تأیید است.');
                }
                $this->assertBase($edit, $source);
                $this->assertReady($edit, $locale);
                $this->apply($article, $translation, $edit, $actorId, $note);
                return;
            }
            $this->invalid('عملیات برای وضعیت فعلی نسخه مجاز نیست.');
        });
    }

    private function apply(ArticleModel $article, ArticleTranslationModel $translation, ArticleLiveEditModel $edit, string $actorId, ?string $note): void
    {
        $snapshot = $edit->snapshot;
        $this->history->capture($article, $actorId, 'پیش از اعمال نسخه جدید');
        // Update content on the existing translation; do not call the slug generator.
        $translation->fill(array_intersect_key($snapshot, array_flip(['title', 'excerpt', 'body_html', 'body_delta'])));
        $translation->save();
        $this->faqs->replaceLocked($article, $edit->locale, $snapshot['faqs'] ?? [], $actorId);
        $translation->touch();
        if ($edit->locale === 'fa') {
            $html = $this->renderer->render($translation->body_html, $translation->body_delta, 'fa');
            $article->reading_time = $this->domainService->calculateReadingTime($html);
        }
        $article->updated_by = $edit->updated_by ?? $actorId;
        $article->save();
        $this->history->capture($article, $actorId, 'اعمال نسخه جدید پس از تأیید');
        $this->audit($article, $edit, $actorId, 'approve', $note);
        $edit->delete();
        $this->faqs->invalidateAfterCommit($article);
    }

    private function audit(ArticleModel $article, ArticleLiveEditModel $edit, string $actorId, string $action, ?string $note): void
    {
        $this->history->record($article, [
            'kind' => 'live_edit', 'language' => $edit->locale, 'action' => $action,
            'edit_id' => $edit->id, 'editor_id' => $edit->updated_by, 'note' => $note,
        ], null, $actorId, 'نسخه جدید مقاله: ' . $action);
    }

    private function publicTranslation(ArticleModel $article, string $locale): ArticleTranslationModel
    {
        if (!in_array($locale, ['fa', 'en'], true)) {
            abort(404);
        }
        $article->loadMissing('translations');
        $translation = $article->translationForLocale($locale);
        $state = $this->seo->forArticles(collect([$article]), $locale)[(string) $article->id] ?? null;
        if (!$translation || !$state?->public || !$state->selfUrl) {
            $this->invalid('نسخه جدید فقط برای ترجمه دارای صفحه منتشرشده و نامک فعال قابل ایجاد است.');
        }
        return $translation;
    }

    private function source(ArticleModel $article, ArticleTranslationModel $translation): array
    {
        return [
            'title' => $translation->title, 'excerpt' => $translation->excerpt,
            'body_html' => $translation->body_html, 'body_delta' => $translation->body_delta,
            'faqs' => $this->faqs->items((string) $article->id, $translation->locale),
            'slug' => $article->getSlugForLocale($translation->locale, false),
            'translation_status' => $translation->translation_status,
        ];
    }

    private function fingerprint(array $source): string
    {
        if (isset($source['body_delta']['blocks'])) {
            unset($source['body_delta']['time']);
        }
        return hash('sha256', json_encode($this->canonical($source), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value);
        }
        return array_map(fn ($item) => $this->canonical($item), $value);
    }

    private function assertBase(?ArticleLiveEditModel $edit, array $source): void
    {
        if ($edit && !hash_equals($edit->base_hash, $this->fingerprint($source))) {
            $this->invalid('محتوای عمومی بعد از ساخت این نسخه تغییر کرده است. نسخه فعلی را بررسی و در صورت نیاز نسخه تازه بسازید.');
        }
    }

    private function assertVersion(?ArticleLiveEditModel $edit, int $version, ?string $editId): void
    {
        if (($edit?->version ?? 0) !== $version || $edit?->id !== $editId) {
            $this->invalid('نسخه در پنجره دیگری تغییر کرده است. صفحه را تازه‌سازی کنید.');
        }
    }

    private function assertReady(ArticleLiveEditModel $edit, string $locale): void
    {
        $snapshot = $edit->snapshot;
        $html = $this->renderer->render($snapshot['body_html'] ?? null, $snapshot['body_delta'] ?? null, $locale);
        $facts = $this->inspector->inspect($html, (string) config('app.url'), null);
        if (!filled($snapshot['title'] ?? null) || !filled(trim($facts->text))) {
            $this->invalid('عنوان و متن قابل مشاهده برای بررسی نسخه لازم است.');
        }
    }

    private function find(ArticleModel $article, string $locale): ?ArticleLiveEditModel
    {
        return ArticleLiveEditModel::query()->where('article_id', $article->id)->where('locale', $locale)->first();
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['live_edit' => $message]);
    }
}
