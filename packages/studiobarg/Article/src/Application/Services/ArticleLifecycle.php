<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Studiobarg\Article\Application\IntegrationEvents\ArticleUpdatedIntegrationEvent;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class ArticleLifecycle
{
    public const LABELS = [
        'draft' => 'پیش‌نویس', 'pending' => 'در انتظار بررسی', 'scheduled' => 'زمان‌بندی شده',
        'published' => 'منتشر شده', 'rejected' => 'رد شده', 'archived' => 'بایگانی شده',
    ];

    public const ACTIONS = [
        'submit' => 'pending', 'publish' => 'published', 'schedule' => 'scheduled',
        'reject' => 'rejected', 'archive' => 'archived', 'return_to_draft' => 'draft',
    ];

    public function __construct(
        private readonly ArticleRevisionHistory $history,
        private readonly ArticleSeoStateQuery $seo,
        private readonly ArticleContentRenderer $renderer,
        private readonly ArticleBodyInspector $inspector,
    ) {}

    public function actions(ArticleModel $article, UserModel $actor): array
    {
        $gate = Gate::forUser($actor);
        if (!$gate->allows('update', $article)) {
            return [];
        }
        $actions = [];
        foreach (self::ACTIONS as $action => $next) {
            if (ArticleStatus::fromString($article->status)->canTransitionTo(ArticleStatus::fromString($next))
                && $gate->allows($this->ability($action), $article)) {
                $actions[] = $action;
            }
        }
        return $actions;
    }

    public function transition(string $articleId, string $action, UserModel $actor, ?string $note = null, ?Carbon $scheduledAt = null): void
    {
        DB::transaction(function () use ($articleId, $action, $actor, $note, $scheduledAt) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($articleId);
            if (!isset(self::ACTIONS[$action])) {
                throw ValidationException::withMessages(['action' => 'عملیات نامعتبر است.']);
            }
            $gate = Gate::forUser($actor);
            $gate->authorize('update', $article);
            $gate->authorize($this->ability($action), $article);
            if (!in_array($action, $this->actions($article, $actor), true)) {
                throw ValidationException::withMessages(['action' => 'این تغییر وضعیت مجاز نیست.']);
            }
            if ($action === 'reject' && !filled(trim((string) $note))) {
                throw ValidationException::withMessages(['note' => 'دلیل رد مقاله را وارد کنید.']);
            }
            if ($action === 'schedule' && (!$scheduledAt || !$scheduledAt->isFuture())) {
                throw ValidationException::withMessages(['scheduled_at' => 'زمان انتشار باید در آینده باشد.']);
            }
            if (in_array($action, ['publish', 'schedule'], true)) {
                $this->assertReady($article);
            }

            $this->apply($article, self::ACTIONS[$action], (string) $actor->getAuthIdentifier(), $note, $scheduledAt);
        });
    }

    public function reviewTranslation(string $articleId, string $locale, string $status, UserModel $actor): void
    {
        DB::transaction(function () use ($articleId, $locale, $status, $actor) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($articleId);
            Gate::forUser($actor)->authorize('update', $article);
            if (!in_array($article->status, ['draft', 'rejected'], true)
                || !in_array($locale, ['fa', 'en'], true) || !in_array($status, ['ready', 'needs_review'], true)) {
                throw ValidationException::withMessages(['translation' => 'تغییر وضعیت ترجمه فقط در پیش‌نویس یا مقاله ردشده مجاز است.']);
            }
            $translation = $article->translations()->where('locale', $locale)->firstOrFail();
            if ($status === 'ready') {
                $this->assertLocaleContent($article, $locale);
            }
            $actorId = (string) $actor->getAuthIdentifier();
            $this->history->capture($article, $actorId, 'پیش از بازبینی ترجمه');
            $translation->update(['translation_status' => $status]);
            $article->update(['updated_by' => $actorId]);
            $this->history->capture($article, $actorId, 'تغییر وضعیت بازبینی ترجمه');
        });
    }

    /** Idempotent and safe when invoked by overlapping scheduler processes. */
    public function publishDue(string $articleId): bool
    {
        return DB::transaction(function () use ($articleId) {
            $article = ArticleModel::query()->lockForUpdate()->find($articleId);
            if (!$article || $article->status !== 'scheduled' || !$article->scheduled_at || $article->scheduled_at->isFuture()) {
                return false;
            }
            try {
                $approver = $article->approved_by ? UserModel::query()->find($article->approved_by) : null;
                if (!$approver || !$article->approved_at || !Gate::forUser($approver)->allows('publish', $article)) {
                    throw ValidationException::withMessages(['action' => 'تأیید مدیر ثبت نشده است.']);
                }
                $this->assertReady($article);
            } catch (ValidationException $exception) {
                $this->apply($article, 'pending', null, collect($exception->errors())->flatten()->first());
                return false;
            }
            $this->apply($article, 'published', null, 'انتشار خودکار زمان‌بندی‌شده');
            return true;
        });
    }

    private function ability(string $action): string
    {
        return match ($action) {
            'publish', 'schedule', 'reject', 'archive' => 'publish',
            'return_to_draft' => 'unpublish',
            default => 'update',
        };
    }

    private function assertReady(ArticleModel $article): void
    {
        $article->load('translations');
        $fa = $article->translationForLocale('fa');
        if (!$fa || $fa->translation_status !== 'ready') {
            throw ValidationException::withMessages(['action' => 'ترجمه فارسی باید آماده انتشار باشد.']);
        }
        $this->assertLocaleContent($article, 'fa');
        foreach ($article->translations as $translation) {
            if ($translation->locale !== 'fa' && $translation->translation_status === 'ready') {
                $this->assertLocaleContent($article, $translation->locale);
            }
        }
    }

    private function assertLocaleContent(ArticleModel $article, string $locale): void
    {
        $article->loadMissing('translations');
        $translation = $article->translationForLocale($locale);
        $state = $this->seo->forArticles(collect([$article]), $locale)[(string) $article->id] ?? null;
        $html = $translation ? $this->renderer->render($translation->body_html, $translation->body_delta, $locale) : '';
        $facts = $this->inspector->inspect($html, (string) config('app.url'), $state?->selfUrl);
        if (!$translation || !filled(trim((string) $translation->title)) || !$state?->selfUrl || !filled(trim($facts->text))) {
            throw ValidationException::withMessages(['action' => "عنوان، متن و نامک فعال زبان {$locale} لازم است."]);
        }
    }

    private function apply(ArticleModel $article, string $to, ?string $actorId, ?string $note, ?Carbon $scheduledAt = null): void
    {
        $from = $article->status;
        $article->status = $to;
        $article->scheduled_at = $to === 'scheduled' ? $scheduledAt : null;
        if ($actorId !== null) {
            $article->updated_by = $actorId;
        }
        $article->internal_note = $note;
        if (in_array($to, ['published', 'scheduled'], true)) {
            if ($actorId !== null) {
                $article->approved_by = $actorId;
                $article->approved_at = now();
            }
            if ($to === 'published' && (!$article->published_at || $article->published_at->isFuture())) {
                $article->published_at = now();
            }
        } elseif ($to !== 'archived') {
            $article->approved_by = null;
            $article->approved_at = null;
        }
        $article->save();
        $this->history->record($article, ['kind' => 'workflow', 'from' => $from, 'to' => $to, 'note' => $note, 'scheduled_at' => $article->scheduled_at?->toAtomString()], null, $actorId, self::LABELS[$from] . ' → ' . self::LABELS[$to]);
        $id = (string) $article->id;
        DB::afterCommit(function () use ($article, $id, $to) {
            app(ArticleCacheManager::class)->invalidateArticle($id, array_filter([$article->getSlugForLocale('fa'), $article->getSlugForLocale('en')]));
            app(EventBusInterface::class)->publish(new ArticleUpdatedIntegrationEvent(articleId: $id, authorId: $article->author_id, categoryId: $article->category_id));
            if ($to === 'published') {
                $domain = app(\Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface::class)->findById($id);
                if ($domain && $domain->isPublished()) {
                    event(new \Studiobarg\Article\Domain\Events\ArticlePublished($domain));
                }
            }
        });
    }
}
