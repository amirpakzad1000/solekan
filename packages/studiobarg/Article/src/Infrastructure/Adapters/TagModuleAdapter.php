<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface;
use Studiobarg\Article\Infrastructure\Models\Tag;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Application\Commands\UpdateTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Application\Handlers\DeleteTagHandler;
use Studiobarg\Tag\Application\Handlers\UpdateTagHandler;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final class TagModuleAdapter implements ArticleTagProviderInterface
{
    public function __construct(
        private readonly ?TagCacheManager $cacheManager = null,
    ) {}

    private function getCacheManager(): TagCacheManager
    {
        return $this->cacheManager ?? app(TagCacheManager::class);
    }

    public function resolveTagId(string $tagValue, string $locale): string
    {
        $tagValue = trim($tagValue);
        if ($tagValue === '') {
            return '';
        }

        // 1. If tagValue is already an existing Tag ID in tags table, keep it
        if (Schema::hasTable('tags') && DB::table('tags')->where('id', $tagValue)->exists()) {
            return $tagValue;
        }

        // 2. If tag_translations table exists, check for existing translation by name
        if (Schema::hasTable('tag_translations')) {
            $existing = DB::table('tag_translations')->where('name', $tagValue)->first();
            if ($existing) {
                $tagId = (string) $existing->tag_id;
                $this->ensureTagSlug($tagId, $tagValue, $locale);
                return $tagId;
            }

            // Create new tag via Tag module handler if available
            if (class_exists(CreateTagHandler::class)) {
                try {
                    /** @var CreateTagHandler $handler */
                    $handler = app(CreateTagHandler::class);
                    $tagId = $handler->handle(new CreateTagCommand([
                        $locale => ['name' => $tagValue],
                    ]));
                    $this->ensureTagSlug($tagId, $tagValue, $locale);
                    return $tagId;
                } catch (\Throwable) {
                    // Fallback to direct persistence
                }
            }

            $tagId = (string) Str::uuid();
            DB::table('tags')->insert([
                'id'         => $tagId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('tag_translations')->insert([
                'id'         => (string) Str::uuid(),
                'tag_id'     => $tagId,
                'locale'     => $locale,
                'name'       => $tagValue,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->ensureTagSlug($tagId, $tagValue, $locale);
            $this->getCacheManager()->invalidateLists();
            return $tagId;
        }

        // 3. Fallback for schema where tags table itself has name and slug
        if (Schema::hasColumn('tags', 'name')) {
            $existing = DB::table('tags')->where('name', $tagValue)->first();
            if ($existing) {
                return (string) $existing->id;
            }

            $tagId = (string) Str::uuid();
            DB::table('tags')->insert([
                'id'         => $tagId,
                'name'       => $tagValue,
                'slug'       => Str::slug($tagValue, '-', null) ?: 'tag-' . substr($tagId, 0, 8),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->ensureTagSlug($tagId, $tagValue, $locale);
            $this->getCacheManager()->invalidateLists();
            return $tagId;
        }

        return (string) Str::uuid();
    }

    public function resolveTagIds(array $tags, string $locale): array
    {
        $resolved = [];
        foreach ($tags as $tagValue) {
            $tagStr = trim((string) $tagValue);
            if ($tagStr === '') {
                continue;
            }
            $id = $this->resolveTagId($tagStr, $locale);
            if ($id !== '') {
                $resolved[] = $id;
            }
        }

        return array_values(array_unique($resolved));
    }

    public function getTagsForArticle(array $rawTags, string $locale): array
    {
        if (empty($rawTags) || !Schema::hasTable('tags')) {
            return [];
        }

        $rawTags = array_values(array_filter(array_map('trim', $rawTags)));
        if (empty($rawTags)) {
            return [];
        }

        $cacheKey = 'article.tags.' . md5(implode(',', $rawTags) . ":{$locale}");

        return $this->getCacheManager()->remember($cacheKey, 3600, function () use ($rawTags, $locale) {
            $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');
            $hasTranslations = Schema::hasTable('tag_translations');
            $hasSlugs = Schema::hasTable('slugs');

            $query = DB::table('tags')
                ->where(function ($q) use ($rawTags, $hasTranslations) {
                    $q->whereIn('tags.id', $rawTags);
                    if ($hasTranslations) {
                        $q->orWhereExists(function ($sub) use ($rawTags) {
                            $sub->select(DB::raw(1))
                                ->from('tag_translations')
                                ->whereColumn('tag_translations.tag_id', 'tags.id')
                                ->whereIn('tag_translations.name', $rawTags);
                        });
                    }
                    if (Schema::hasColumn('tags', 'name')) {
                        $q->orWhereIn('tags.name', $rawTags);
                    }
                });

            if ($hasTranslations) {
                $query->leftJoin('tag_translations as tt_curr', function ($join) use ($locale) {
                    $join->on('tags.id', '=', 'tt_curr.tag_id')->where('tt_curr.locale', '=', $locale);
                });
                $query->leftJoin('tag_translations as tt_def', function ($join) use ($defaultLocale) {
                    $join->on('tags.id', '=', 'tt_def.tag_id')->where('tt_def.locale', '=', $defaultLocale);
                });
            }

            if ($hasSlugs) {
                $query->leftJoin('slugs as s_curr', function ($join) use ($locale) {
                    $join->on('tags.id', '=', 's_curr.model_id')
                        ->whereIn('s_curr.model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                        ->where('s_curr.locale', '=', $locale)
                        ->where('s_curr.status', '=', 'active');
                });
                $query->leftJoin('slugs as s_def', function ($join) use ($defaultLocale) {
                    $join->on('tags.id', '=', 's_def.model_id')
                        ->whereIn('s_def.model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                        ->where('s_def.locale', '=', $defaultLocale)
                        ->where('s_def.status', '=', 'active');
                });
            }

            $selects = ['tags.id'];
            if ($hasTranslations) {
                $selects[] = 'tt_curr.name as translated_name';
                $selects[] = 'tt_def.name as fallback_name';
            }
            if (Schema::hasColumn('tags', 'name')) {
                $selects[] = 'tags.name as main_name';
            }
            if ($hasSlugs) {
                $selects[] = 's_curr.slug as central_slug';
                $selects[] = 's_def.slug as fallback_slug';
            }
            if (Schema::hasColumn('tags', 'slug')) {
                $selects[] = 'tags.slug as main_slug';
            }

            $records = $query->select($selects)->get();

            $tagsData = [];
            $foundKeys = [];

            foreach ($records as $record) {
                $id = (string) $record->id;

                // Resilient locale resolution: active locale first, then default locale, then any translation, then main_name
                $name = '';
                if ($hasTranslations) {
                    $translatedName = $record->translated_name !== null ? trim((string) $record->translated_name) : '';
                    $fallbackName = isset($record->fallback_name) && $record->fallback_name !== null ? trim((string) $record->fallback_name) : '';

                    if ($translatedName !== '') {
                        $name = $translatedName;
                    } elseif ($fallbackName !== '') {
                        $name = $fallbackName;
                    } else {
                        $anyTrans = DB::table('tag_translations')
                            ->where('tag_id', $id)
                            ->whereNotNull('name')
                            ->where('name', '!=', '')
                            ->value('name');
                        $name = $anyTrans ? trim((string) $anyTrans) : '';
                    }
                }

                if ($name === '') {
                    $name = (string) ($record->main_name ?? $id);
                }

                // Resolve slug: active locale slug first, then fallback locale slug, then any slug in slugs table, then main_slug
                $slug = (string) ($record->central_slug ?? '');
                if ($slug === '' && !empty($record->fallback_slug)) {
                    $slug = (string) $record->fallback_slug;
                }
                if ($slug === '' && $hasSlugs) {
                    $anySlug = DB::table('slugs')
                        ->whereIn('model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                        ->where('model_id', $id)
                        ->where('status', 'active')
                        ->value('slug');
                    if ($anySlug) {
                        $slug = (string) $anySlug;
                    }
                }
                if ($slug === '' && Schema::hasColumn('tags', 'slug') && !empty($record->main_slug)) {
                    $slug = (string) $record->main_slug;
                }
                if ($slug === '') {
                    $slug = Str::slug($name, '-', null) ?: $id;
                }

                $tagsData[] = [
                    'id'   => $id,
                    'name' => $name,
                    'slug' => $slug,
                ];
                $foundKeys[$id] = true;
                $foundKeys[$name] = true;
            }

            // Only append raw tags if tag_translations table does not exist
            if (!$hasTranslations) {
                foreach ($rawTags as $raw) {
                    if (!isset($foundKeys[$raw])) {
                        $tagsData[] = [
                            'id'   => $raw,
                            'name' => $raw,
                            'slug' => Str::slug($raw, '-', null) ?: $raw,
                        ];
                    }
                }
            }

            return $tagsData;
        });
    }

    public function getAllTagsForSelect(?string $locale = null, int $limit = 100): array
    {
        if (!Schema::hasTable('tags')) {
            return [];
        }

        $cacheKey = "tag.select." . ($locale ?: 'bilingual');

        return $this->getCacheManager()->remember($cacheKey, 3600, function () use ($locale, $limit) {
            $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');

            if (Schema::hasTable('tag_translations')) {
                if ($locale !== null && $locale !== '' && $locale !== 'bilingual') {
                    $results = DB::table('tags')
                        ->leftJoin('tag_translations as tt_curr', function ($join) use ($locale) {
                            $join->on('tags.id', '=', 'tt_curr.tag_id')->where('tt_curr.locale', '=', $locale);
                        })
                        ->leftJoin('tag_translations as tt_def', function ($join) use ($defaultLocale) {
                            $join->on('tags.id', '=', 'tt_def.tag_id')->where('tt_def.locale', '=', $defaultLocale);
                        })
                        ->select([
                            'tags.id',
                            DB::raw('COALESCE(tt_curr.name, tt_def.name, tags.id) as name'),
                        ])
                        ->orderBy('name')
                        ->limit($limit)
                        ->get();

                    return $results->map(fn($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])->all();
                }

                // Bilingual format ($locale is null or 'bilingual')
                $results = DB::table('tags')
                    ->leftJoin('tag_translations as tt_fa', function ($join) {
                        $join->on('tags.id', '=', 'tt_fa.tag_id')->where('tt_fa.locale', '=', 'fa');
                    })
                    ->leftJoin('tag_translations as tt_en', function ($join) {
                        $join->on('tags.id', '=', 'tt_en.tag_id')->where('tt_en.locale', '=', 'en');
                    })
                    ->select([
                        'tags.id',
                        'tt_fa.name as fa_name',
                        'tt_en.name as en_name',
                    ])
                    ->orderBy(DB::raw('COALESCE(tt_fa.name, tt_en.name, tags.id)'))
                    ->limit($limit)
                    ->get();

                return $results->map(function ($row) {
                    $fa = trim((string) ($row->fa_name ?? ''));
                    $en = trim((string) ($row->en_name ?? ''));
                    if ($fa !== '' && $en !== '') {
                        $label = "{$fa} ({$en})";
                    } elseif ($fa !== '') {
                        $label = $fa;
                    } elseif ($en !== '') {
                        $label = $en;
                    } else {
                        $label = (string) $row->id;
                    }

                    return ['id' => (string) $row->id, 'name' => $label];
                })->all();
            }

            if (Schema::hasColumn('tags', 'name')) {
                return DB::table('tags')
                    ->select(['id', 'name'])
                    ->orderBy('name')
                    ->limit($limit)
                    ->get()
                    ->map(fn($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])
                    ->all();
            }

            return [];
        });
    }

    public function getSelectedTagsForArticle(array $tagIds, ?string $locale = null, bool $onlyWithTranslation = false): array
    {
        if (empty($tagIds) || !Schema::hasTable('tags')) {
            return [];
        }

        $tagIds = array_values(array_filter(array_map('trim', $tagIds)));
        if (empty($tagIds)) {
            return [];
        }

        $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');

        if (Schema::hasTable('tag_translations')) {
            if ($locale !== null && $locale !== '' && $locale !== 'bilingual') {
                $query = DB::table('tags')
                    ->whereIn('tags.id', $tagIds)
                    ->leftJoin('tag_translations as tt_curr', function ($join) use ($locale) {
                        $join->on('tags.id', '=', 'tt_curr.tag_id')->where('tt_curr.locale', '=', $locale);
                    });

                if ($onlyWithTranslation) {
                    $query->whereNotNull('tt_curr.name');
                    $query->select([
                        'tags.id',
                        'tt_curr.name as name',
                    ]);
                } else {
                    $query->leftJoin('tag_translations as tt_def', function ($join) use ($defaultLocale) {
                        $join->on('tags.id', '=', 'tt_def.tag_id')->where('tt_def.locale', '=', $defaultLocale);
                    })
                    ->select([
                        'tags.id',
                        DB::raw('COALESCE(tt_curr.name, tt_def.name, tags.id) as name'),
                    ]);
                }

                $results = $query->get();

                return $results->map(fn($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])->all();
            }

            // Bilingual format ($locale is null or 'bilingual')
            $results = DB::table('tags')
                ->whereIn('tags.id', $tagIds)
                ->leftJoin('tag_translations as tt_fa', function ($join) {
                    $join->on('tags.id', '=', 'tt_fa.tag_id')->where('tt_fa.locale', '=', 'fa');
                })
                ->leftJoin('tag_translations as tt_en', function ($join) {
                    $join->on('tags.id', '=', 'tt_en.tag_id')->where('tt_en.locale', '=', 'en');
                })
                ->select([
                    'tags.id',
                    'tt_fa.name as fa_name',
                    'tt_en.name as en_name',
                ])
                ->get();

            return $results->map(function ($row) {
                $fa = trim((string) ($row->fa_name ?? ''));
                $en = trim((string) ($row->en_name ?? ''));
                if ($fa !== '' && $en !== '') {
                    $label = "{$fa} ({$en})";
                } elseif ($fa !== '') {
                    $label = $fa;
                } elseif ($en !== '') {
                    $label = $en;
                } else {
                    $label = (string) $row->id;
                }

                return ['id' => (string) $row->id, 'name' => $label];
            })->all();
        }

        if (Schema::hasColumn('tags', 'name')) {
            return DB::table('tags')
                ->whereIn('id', $tagIds)
                ->select(['id', 'name'])
                ->get()
                ->map(fn($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])
                ->all();
        }

        return [];
    }

    public function findTagIdBySlug(string $slug, string $locale): ?string
    {
        $cacheKey = "tag.slug_to_id.{$locale}." . md5($slug);

        return $this->getCacheManager()->remember($cacheKey, 3600, function () use ($slug) {
            if (Schema::hasTable('slugs')) {
                $slugRow = DB::table('slugs')
                    ->whereIn('model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                    ->where('slug', $slug)
                    ->where('status', 'active')
                    ->first();

                if ($slugRow) {
                    return (string) $slugRow->model_id;
                }
            }

            if (Schema::hasTable('tag_translations')) {
                $transRow = DB::table('tag_translations')->where('name', $slug)->first();
                if ($transRow) {
                    return (string) $transRow->tag_id;
                }
            }

            if (Schema::hasColumn('tags', 'slug')) {
                $tagRow = DB::table('tags')->where('slug', $slug)->first();
                if ($tagRow) {
                    return (string) $tagRow->id;
                }
            }

            return null;
        });
    }

    public function findTagBySlug(string $slug, string $locale): ?array
    {
        $tagId = $this->findTagIdBySlug($slug, $locale);
        if ($tagId === null) {
            return null;
        }

        $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');
        $name = $tagId;

        if (Schema::hasTable('tag_translations')) {
            $t = DB::table('tag_translations')
                ->where('tag_id', $tagId)
                ->where('locale', $locale)
                ->first();

            if ($t && trim((string) ($t->name ?? '')) !== '') {
                $name = (string) $t->name;
            } else {
                $tDef = DB::table('tag_translations')
                    ->where('tag_id', $tagId)
                    ->where('locale', $defaultLocale)
                    ->first();
                if ($tDef && trim((string) ($tDef->name ?? '')) !== '') {
                    $name = (string) $tDef->name;
                }
            }
        }

        return [
            'id'   => $tagId,
            'name' => $name,
            'slug' => $slug,
        ];
    }

    public function findTagModelById(string $id): mixed
    {
        return Tag::query()->with('translations')->find($id);
    }

    public function resolveRouteBinding(mixed $value, string $locale): mixed
    {
        $valueStr = (string) $value;
        $decodedValue = urldecode($valueStr);

        // 1. Direct key match (UUID or numeric ID)
        if (Str::isUuid($valueStr) || is_numeric($valueStr)) {
            $byKey = Tag::query()->find($valueStr);
            if ($byKey) {
                return $byKey;
            }
        }

        // 2. Central slugs table lookup
        if (Schema::hasTable('slugs')) {
            $slugRow = DB::table('slugs')
                ->where('locale', $locale)
                ->whereIn('model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                ->where(function ($q) use ($valueStr, $decodedValue) {
                    $q->where('slug', $valueStr)->orWhere('slug', $decodedValue);
                })
                ->where('status', 'active')
                ->first();

            if (!$slugRow) {
                $slugRow = DB::table('slugs')
                    ->whereIn('model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                    ->where(function ($q) use ($valueStr, $decodedValue) {
                        $q->where('slug', $valueStr)->orWhere('slug', $decodedValue);
                    })
                    ->where('status', 'active')
                    ->first();
            }

            if ($slugRow) {
                $model = Tag::query()->find($slugRow->model_id);
                if ($model) {
                    return $model;
                }
            }
        }

        // 3. Fallback: tag translations table lookup by name
        if (Schema::hasTable('tag_translations')) {
            $trans = DB::table('tag_translations')
                ->where(function ($q) use ($valueStr, $decodedValue) {
                    $q->where('name', $valueStr)->orWhere('name', $decodedValue);
                })
                ->first();

            if ($trans) {
                return Tag::query()->find($trans->tag_id);
            }
        }

        // 4. Fallback if tags table has slug column
        if (Schema::hasColumn('tags', 'slug')) {
            return Tag::query()->where('slug', $valueStr)->orWhere('slug', $decodedValue)->first();
        }

        return null;
    }

    public function paginateTags(string $locale, ?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = Tag::query()->withCount('articles')->with('translations');

        if ($search !== null && trim($search) !== '') {
            $s = trim($search);
            $query->where(function ($qb) use ($s) {
                if (Schema::hasColumn('tags', 'name')) {
                    $qb->where('name', 'like', "%{$s}%");
                } else {
                    $qb->whereHas('translations', function ($tr) use ($s) {
                        $tr->where('name', 'like', "%{$s}%");
                    });
                }
                if (Schema::hasColumn('tags', 'slug')) {
                    $qb->orWhere('slug', 'like', "%{$s}%");
                }
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
    }

    public function createTag(array $translations): string
    {
        return DB::transaction(function () use ($translations) {
            $existingId = null;
            if (Schema::hasTable('tag_translations')) {
                foreach ($translations as $loc => $fields) {
                    if (!empty($fields['name'])) {
                        $existing = DB::table('tag_translations')
                            ->where('name', trim((string) $fields['name']))
                            ->first();
                        if ($existing) {
                            $existingId = (string) $existing->tag_id;
                            break;
                        }
                    }
                }
            }

            if ($existingId !== null) {
                $tagId = $existingId;
                // Add any missing translations for this existing tag
                if (Schema::hasTable('tag_translations')) {
                    foreach ($translations as $loc => $fields) {
                        if (empty($fields['name'])) {
                            continue;
                        }
                        $hasLocale = DB::table('tag_translations')
                            ->where('tag_id', $tagId)
                            ->where('locale', (string) $loc)
                            ->exists();
                        if (!$hasLocale) {
                            DB::table('tag_translations')->insert([
                                'id'         => (string) Str::uuid(),
                                'tag_id'     => $tagId,
                                'locale'     => (string) $loc,
                                'name'       => trim((string) $fields['name']),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            } else {
                $tagId = (string) Str::uuid();

                // 1. Delegate to Tag module CreateTagHandler if present
                if (class_exists(CreateTagHandler::class)) {
                    try {
                        /** @var CreateTagHandler $handler */
                        $handler = app(CreateTagHandler::class);
                        $tagId = $handler->handle(new CreateTagCommand($translations));
                    } catch (\Throwable) {
                        $tagId = $this->directCreateTag($tagId, $translations);
                    }
                } else {
                    $tagId = $this->directCreateTag($tagId, $translations);
                }
            }

            // 2. Ensure slugs exist in central slugs table for each translation
            $slugs = [];
            foreach ($translations as $loc => $fields) {
                if (!empty($fields['name'])) {
                    $slug = $this->ensureTagSlug($tagId, (string) $fields['name'], (string) $loc, $fields['slug'] ?? null);
                    if ($slug !== '') {
                        $slugs[] = $slug;
                    }
                }
            }

            DB::afterCommit(fn() => $this->getCacheManager()->invalidateTag($tagId, $slugs));

            return $tagId;
        });
    }

    public function updateTag(string $tagId, array $translations): void
    {
        DB::transaction(function () use ($tagId, $translations) {
            // 1. Delegate to Tag module UpdateTagHandler if present
            if (class_exists(UpdateTagHandler::class)) {
                try {
                    /** @var UpdateTagHandler $handler */
                    $handler = app(UpdateTagHandler::class);
                    $handler->handle(new UpdateTagCommand(tagId: $tagId, translations: $translations));
                } catch (\Throwable) {
                    $this->directUpdateTag($tagId, $translations);
                }
            } else {
                $this->directUpdateTag($tagId, $translations);
            }

            // 2. Update slugs in central slugs table
            $slugs = [];
            foreach ($translations as $loc => $fields) {
                if (!empty($fields['name'])) {
                    $slug = $this->ensureTagSlug($tagId, (string) $fields['name'], (string) $loc, $fields['slug'] ?? null);
                    if ($slug !== '') {
                        $slugs[] = $slug;
                    }
                }
            }

            DB::afterCommit(fn() => $this->getCacheManager()->invalidateTag($tagId, $slugs));
        });
    }

    public function deleteTag(string $tagId): void
    {
        DB::transaction(function () use ($tagId) {
            // 1. Delegate to Tag module DeleteTagHandler if present
            if (class_exists(DeleteTagHandler::class)) {
                try {
                    /** @var DeleteTagHandler $handler */
                    $handler = app(DeleteTagHandler::class);
                    $handler->handle(new DeleteTagCommand(tagId: $tagId));
                } catch (\Throwable) {
                    $this->directDeleteTag($tagId);
                }
            } else {
                $this->directDeleteTag($tagId);
            }

            // 2. Detach from articles and cleanup central slugs
            if (Schema::hasTable('article_tag')) {
                DB::table('article_tag')->where('tag_id', $tagId)->delete();
            }
            if (Schema::hasTable('slugs')) {
                DB::table('slugs')->where('model_id', $tagId)
                    ->whereIn('model_type', ['tag', 'Tag', TagModel::class, Tag::class])
                    ->delete();
            }

            DB::afterCommit(fn() => $this->getCacheManager()->invalidateTag($tagId));
        });
    }

    private function directCreateTag(string $id, array $translations): string
    {
        if (Schema::hasTable('tags')) {
            DB::table('tags')->insert([
                'id'         => $id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('tag_translations')) {
            foreach ($translations as $loc => $fields) {
                if (empty($fields['name'])) {
                    continue;
                }
                DB::table('tag_translations')->insert([
                    'id'         => (string) Str::uuid(),
                    'tag_id'     => $id,
                    'locale'     => (string) $loc,
                    'name'       => (string) $fields['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $id;
    }

    private function directUpdateTag(string $id, array $translations): void
    {
        if (Schema::hasTable('tag_translations')) {
            $now = now();
            foreach ($translations as $loc => $fields) {
                if (empty($fields['name'])) {
                    continue;
                }
                $existing = DB::table('tag_translations')
                    ->where('tag_id', $id)
                    ->where('locale', (string) $loc)
                    ->first();

                if ($existing) {
                    DB::table('tag_translations')
                        ->where('id', $existing->id)
                        ->update([
                            'name'       => (string) $fields['name'],
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('tag_translations')->insert([
                        'id'         => (string) Str::uuid(),
                        'tag_id'     => $id,
                        'locale'     => (string) $loc,
                        'name'       => (string) $fields['name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    private function directDeleteTag(string $id): void
    {
        if (Schema::hasTable('tag_translations')) {
            DB::table('tag_translations')->where('tag_id', $id)->delete();
        }
        if (Schema::hasTable('tags')) {
            DB::table('tags')->where('id', $id)->delete();
        }
    }

    private function ensureTagSlug(string $tagId, string $name, string $locale, ?string $customSlug = null): string
    {
        if (!Schema::hasTable('slugs')) {
            return '';
        }

        $types = ['tag', 'Tag', TagModel::class, Tag::class];

        $existing = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->where('model_id', $tagId)
            ->where('locale', $locale)
            ->first();

        // If no custom slug requested and a slug already exists, preserve it as-is
        if ($existing && ($customSlug === null || trim($customSlug) === '')) {
            return (string) $existing->slug;
        }

        // Strip locale prefixes like "en/tags/", "fa/articles/tag/", etc. from customSlug
        // before slugifying, so DB never stores paths with slashes.
        $rawSlug = ($customSlug && trim($customSlug) !== '') ? trim($customSlug) : trim($name);

        // Remove any leading locale/segment prefixes (e.g. "en/tags/", "fa/articles/tag/")
        $rawSlug = preg_replace('#^[a-z]{2}(?:/[a-z_-]+)+/#i', '', $rawSlug);
        // Strip remaining slashes
        $rawSlug = str_replace('/', '-', $rawSlug);

        $baseSlug = Str::slug($rawSlug, '-', null);

        if ($baseSlug === '') {
            $baseSlug = 'tag-' . substr($tagId, 0, 8);
        }

        $slug = $baseSlug;
        $counter = 1;
        while (DB::table('slugs')->where('slug', $slug)->where('locale', $locale)->where('model_id', '!=', $tagId)->exists()) {
            $counter++;
            $slug = "{$baseSlug}-{$counter}";
        }

        $now = now();

        if ($existing) {
            if ($existing->slug !== $slug) {
                // If slug changed, record history (without mutating the parent primary key)
                if (Schema::hasTable('slug_histories')) {
                    DB::table('slug_histories')->insert([
                        'id'         => (string) Str::uuid(),
                        'slug_id'    => $existing->id,
                        'old_slug'   => $existing->slug,
                        'new_slug'   => $slug,
                        'locale'     => $locale,
                        'model_type' => 'tag',
                        'model_id'   => $tagId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('slugs')
                    ->where('id', $existing->id)
                    ->update([
                        'slug'       => $slug,
                        'status'     => 'active',
                        'updated_at' => $now,
                    ]);
            }

            return $slug;
        }

        // Insert new record with fresh UUID
        DB::table('slugs')->insert([
            'id'         => (string) Str::uuid(),
            'model_type' => 'tag',
            'model_id'   => $tagId,
            'locale'     => $locale,
            'slug'       => $slug,
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $slug;
    }
}
