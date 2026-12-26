<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleRevisionModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class ArticleRevisionHistory
{
    private const FIELDS = ['title', 'body_html', 'body_delta', 'excerpt', 'short_description', 'translation_status', 'translation_provider'];

    /** Call within the transaction that changes the article, before and after an edit. */
    public function capture(ArticleModel $article, ?string $actorId, string $summary): void
    {
        foreach ($article->translations()->get() as $translation) {
            $snapshot = ['kind' => 'translation'];
            foreach (self::FIELDS as $field) {
                $snapshot[$field] = $translation->{$field};
            }
            $latest = $article->revisions()->where('locale', $translation->locale)->orderByDesc('id')->first();
            // The database may reorder JSON object keys.
            if ($latest && $this->comparable($latest->snapshot) === $this->comparable($snapshot)) {
                continue;
            }

            $this->record($article, $snapshot, $translation->locale, $actorId, $summary);
        }
    }

    private function comparable(mixed $snapshot): mixed
    {
        if (is_array($snapshot) && isset($snapshot['body_delta']['blocks'])) {
            // Editor.js writes a fresh timestamp on every save, even when content is unchanged.
            unset($snapshot['body_delta']['time']);
        }
        return $this->canonical($snapshot);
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

    public function record(ArticleModel $article, array $snapshot, ?string $locale, ?string $actorId, string $summary): void
    {
        $article->revisions()->create([
            'locale' => $locale,
            'snapshot' => $snapshot,
            'change_summary' => mb_substr($summary, 0, 500),
            'created_by' => $actorId,
            'created_at' => now(),
        ]);
    }

    public function restore(string $articleId, string $revisionId, UserModel $actor): void
    {
        DB::transaction(function () use ($articleId, $revisionId, $actor) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($articleId);
            Gate::forUser($actor)->authorize('update', $article);
            if ($article->status !== 'draft') {
                throw ValidationException::withMessages(['revision' => 'برای بازیابی نسخه، ابتدا مقاله را به پیش‌نویس بازگردانید.']);
            }

            /** @var ArticleRevisionModel $revision */
            $revision = $article->revisions()->whereKey($revisionId)->firstOrFail();
            $snapshot = $revision->snapshot;
            if (($snapshot['kind'] ?? null) !== 'translation' || !in_array($revision->locale, ['fa', 'en'], true) || !filled($snapshot['title'] ?? null)) {
                throw ValidationException::withMessages(['revision' => 'این رکورد، نسخه قابل بازیابی محتوا نیست.']);
            }

            $actorId = (string) $actor->getAuthIdentifier();
            $this->capture($article, $actorId, 'پیش از بازیابی');
            $sanitizer = app(EditorJsSanitizer::class);
            // Do not restore routing, SEO, relations, approval, or publication dates.
            $translation = $article->translations()->firstOrNew(['locale' => $revision->locale]);
            $translation->fill([
                'title' => $snapshot['title'],
                'body_html' => isset($snapshot['body_html']) ? $sanitizer->sanitizeHtml($snapshot['body_html']) : null,
                'body_delta' => isset($snapshot['body_delta']['blocks']) ? $sanitizer->sanitize($snapshot['body_delta']) : ($snapshot['body_delta'] ?? null),
                'excerpt' => $snapshot['excerpt'] ?? null,
                'short_description' => $snapshot['short_description'] ?? null,
                'translation_provider' => $snapshot['translation_provider'] ?? 'manual',
                'translation_status' => 'needs_review',
            ]);
            $translation->save();
            if ($revision->locale === 'fa') {
                $body = app(ArticleContentRenderer::class)->render($translation->body_html, $translation->body_delta, 'fa');
                $article->reading_time = app(\Studiobarg\Article\Domain\Services\ArticleDomainService::class)->calculateReadingTime($body);
            }
            $article->updated_by = $actorId;
            $article->save();
            $this->capture($article, $actorId, 'بازیابی نسخه ' . $revisionId);
        });
    }
}
