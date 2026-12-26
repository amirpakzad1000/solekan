<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;

final class EloquentArticleSlugResolver implements ArticleSlugResolverInterface
{
    public function resolveSlug(string $articleId, string $locale): ?string
    {
        if (!Schema::hasTable('slugs')) {
            return null;
        }

        $slug = DB::table('slugs')
            ->where('model_id', $articleId)
            ->whereIn('model_type', ['article', 'Article', 'Studiobarg\Article\Infrastructure\Models\ArticleModel'])
            ->where('locale', $locale)
            ->where('status', 'active')
            ->value('slug');

        return $slug ? (string) $slug : null;
    }

    public function resolveAllSlugs(string $articleId): array
    {
        if (!Schema::hasTable('slugs')) {
            return [];
        }

        return DB::table('slugs')
            ->where('model_id', $articleId)
            ->whereIn('model_type', ['article', 'Article', 'Studiobarg\Article\Infrastructure\Models\ArticleModel'])
            ->where('status', 'active')
            ->pluck('slug', 'locale')
            ->toArray();
    }

    public function batchResolveSlugsForLocale(array $articleIds, string $locale): array
    {
        if (empty($articleIds)) {
            return [];
        }

        return DB::table('slugs')
            ->whereIn('model_id', $articleIds)
            ->whereIn('model_type', ['article', 'Article', 'Studiobarg\Article\Infrastructure\Models\ArticleModel'])
            ->where('locale', $locale)
            ->where('status', 'active')
            ->pluck('slug', 'model_id')
            ->toArray();
    }

    public function findArticleIdBySlug(string $slug, ?string $locale = null): ?string
    {
        if (!Schema::hasTable('slugs')) {
            return null;
        }

        $locale = $locale ?? app()->getLocale();
        $types = ['article', 'Article', 'Studiobarg\Article\Infrastructure\Models\ArticleModel'];
        $candidates = $this->slugLookupCandidates($slug, $locale);

        // 1. Exact match within requested locale
        $id = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->where('locale', $locale)
            ->whereIn('slug', $candidates)
            ->value('model_id');

        if ($id) {
            return (string) $id;
        }

        // 2. Leaf suffix match within requested locale
        $leaf = $this->slugLeaf($slug);
        if ($leaf !== '') {
            $id = DB::table('slugs')
                ->whereIn('model_type', $types)
                ->where('locale', $locale)
                ->where(function ($q) use ($leaf) {
                    $q->where('slug', $leaf)
                      ->orWhere('slug', 'like', '%/' . $leaf);
                })
                ->value('model_id');

            if ($id) {
                return (string) $id;
            }
        }

        // 3. Cross-locale fallback
        $id = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->whereIn('slug', $candidates)
            ->value('model_id');

        return $id ? (string) $id : null;
    }

    public function syncSlugs(string $articleId, array $translations, string $morphClass = 'article'): void
    {
        if (!Schema::hasTable('slugs')) {
            return;
        }

        foreach ($translations as $loc => $data) {
            $rawSlug = $data['slug'] ?? ($data['slug_en'] ?? null);
            if (empty($rawSlug) && !empty($data['title'])) {
                $rawSlug = Str::slug((string) $data['title']);
            }

            if (!empty($rawSlug)) {
                $cleanSlug = trim((string) $rawSlug, '/');

                DB::table('slugs')->updateOrInsert(
                    [
                        'model_type' => $morphClass,
                        'model_id'   => $articleId,
                        'locale'     => (string) $loc,
                    ],
                    [
                        'slug'       => $cleanSlug,
                        'status'     => 'active',
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    private function slugLookupCandidates(string $value, string $locale): array
    {
        $candidates = [$value];
        if (!str_starts_with($value, $locale . '/')) {
            $candidates[] = $locale . '/' . $value;
        }

        $parts = explode('/', $value, 2);
        if (count($parts) === 2 && strlen($parts[0]) === 2) {
            $candidates[] = $parts[1];
        }

        return array_unique($candidates);
    }

    private function slugLeaf(string $slug): string
    {
        $slug = trim($slug, '/');
        $segments = explode('/', $slug);
        return (string) end($segments);
    }
}
