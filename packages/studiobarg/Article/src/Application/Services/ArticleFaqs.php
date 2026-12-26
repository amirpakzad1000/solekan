<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class ArticleFaqs
{
    public function __construct(private readonly ArticleRevisionHistory $history) {}

    /** @return list<array{question:string,answer:string}> */
    public function items(string $articleId, string $locale): array
    {
        return DB::table('article_faqs')->where('article_id', $articleId)->where('locale', $locale)
            ->orderBy('sort_order')->orderBy('id')->get(['question', 'answer'])
            ->map(static fn ($row) => ['question' => $row->question, 'answer' => $row->answer])->all();
    }

    public static function rules(string $prefix = 'faqs'): array
    {
        return [
            $prefix => 'nullable|array|max:20',
            "{$prefix}.*" => 'array:question,answer',
            "{$prefix}.*.question" => 'nullable|string|max:255',
            "{$prefix}.*.answer" => 'nullable|string|max:4000',
        ];
    }

    /** Normalize ordered plain-text inputs; completely blank rows are ignored. */
    public function normalize(array $rows, string $prefix = 'faqs'): array
    {
        $items = [];
        foreach ($rows as $i => $row) {
            $question = trim(strip_tags((string) ($row['question'] ?? '')));
            $answer = trim(strip_tags((string) ($row['answer'] ?? '')));
            if ($question === '' && $answer === '') {
                continue;
            }
            if ($question === '' || $answer === '') {
                throw ValidationException::withMessages(["{$prefix}.{$i}" => 'سؤال و پاسخ هر دو الزامی هستند.']);
            }
            $items[] = ['question' => $question, 'answer' => $answer];
        }
        return $items;
    }

    /** Both locales are optional; an explicit marker with no rows clears only that locale. */
    public static function localizedRules(): array
    {
        return [
            'faq_present' => 'nullable|array:fa,en',
            'faq_present.*' => 'accepted',
            'faqs' => 'nullable|array:fa,en',
        ] + self::rules('faqs.fa') + self::rules('faqs.en');
    }

    /** @return array<string, list<array{question:string,answer:string}>>|null */
    public function formPayload(array $data): ?array
    {
        $payload = [];
        foreach (['fa', 'en'] as $locale) {
            if (array_key_exists($locale, $data['faq_present'] ?? []) || array_key_exists($locale, $data['faqs'] ?? [])) {
                $payload[$locale] = $this->normalize($data['faqs'][$locale] ?? [], 'faqs.' . $locale);
            }
        }

        return $payload === [] ? null : $payload;
    }

    /** Called after translations are saved, inside the article write transaction. */
    public function syncLocalizedLocked(ArticleModel $article, array $payload, string $actorId): void
    {
        foreach ($payload as $locale => $items) {
            if (!in_array($locale, ['fa', 'en'], true)) {
                throw ValidationException::withMessages(['faqs' => 'زبان سوالات متداول معتبر نیست.']);
            }
            $translation = $article->translations()->where('locale', $locale)->first();
            if (!$translation || !filled($translation->title)) {
                if ($items !== []) {
                    throw ValidationException::withMessages(['faqs.' . $locale => 'ابتدا عنوان مقاله را به این زبان وارد کنید.']);
                }
                continue;
            }

            if ($this->replaceLocked($article, $locale, $items, $actorId)) {
                $translation->touch();
            }
        }
    }

    public function saveDraft(string $articleId, string $locale, array $rows, UserModel $actor): void
    {
        DB::transaction(function () use ($articleId, $locale, $rows, $actor) {
            $article = ArticleModel::query()->lockForUpdate()->findOrFail($articleId);
            Gate::forUser($actor)->authorize('update', $article);
            if (!in_array($locale, ['fa', 'en'], true) || !in_array($article->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages(['faqs' => 'سوالات مقاله منتشرشده را از نسخه در حال ویرایش تغییر دهید.']);
            }
            $translation = $article->translations()->where('locale', $locale)->firstOrFail();
            $actorId = (string) $actor->getAuthIdentifier();
            if ($this->replaceLocked($article, $locale, $this->normalize($rows), $actorId)) {
                $translation->touch();
                $article->update(['updated_by' => $actorId]);
                $this->invalidateAfterCommit($article);
            }
        });
    }

    /** The caller must hold the article row lock and transaction. */
    public function replaceLocked(ArticleModel $article, string $locale, array $items, string $actorId): bool
    {
        $id = (string) $article->id;
        $before = $this->items($id, $locale);
        if ($before === $items) {
            return false;
        }
        DB::table('article_faqs')->where('article_id', $id)->where('locale', $locale)->delete();
        foreach ($items as $order => $item) {
            DB::table('article_faqs')->insert([
                'id' => (string) Str::uuid(), 'article_id' => $id, 'locale' => $locale,
                'question' => $item['question'], 'answer' => $item['answer'], 'sort_order' => $order,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // FAQ events are separate from recoverable translation snapshots.
        $this->history->record($article, ['kind' => 'faq', 'language' => $locale, 'before' => $before, 'after' => $items], null, $actorId, 'تغییر سوالات متداول');
        return true;
    }

    public function invalidateAfterCommit(ArticleModel $article): void
    {
        $id = (string) $article->id;
        $slugs = array_filter([$article->getSlugForLocale('fa'), $article->getSlugForLocale('en')]);
        DB::afterCommit(static fn () => app(ArticleCacheManager::class)->invalidateArticle($id, $slugs));
    }
}
