<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Persistence;

use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Studiobarg\Tag\Domain\Ports\TagSlugGridPortInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EloquentTagQueryService
{
    public function __construct(private readonly ?TagSlugGridPortInterface $slugGrid = null) {}

    public function getTagsForGrid(string $locale): Collection
    {
        return $this->decorate($this->query($locale)->get(), $locale);
    }

    public function paginateForGrid(string $locale, int $perPage = 25): LengthAwarePaginator
    {
        $page = $this->query($locale)->paginate(max(1, min(100, $perPage)));
        $page->setCollection($this->decorate($page->getCollection(), $locale));
        return $page;
    }

    private function query(string $locale): Builder
    {
        $hasTranslations = Schema::hasTable('tag_translations');

        $query = DB::table('tags');

        if ($hasTranslations) {
            $query->leftJoin('tag_translations as tt_curr', function ($join) use ($locale): void {
                $join->on('tags.id', '=', 'tt_curr.tag_id')
                    ->where('tt_curr.locale', '=', $locale);
            })
            ->leftJoin('tag_translations as tt_fa', function ($join): void {
                $join->on('tags.id', '=', 'tt_fa.tag_id')
                    ->where('tt_fa.locale', '=', 'fa');
            })
            ->leftJoin('tag_translations as tt_en', function ($join): void {
                $join->on('tags.id', '=', 'tt_en.tag_id')
                    ->where('tt_en.locale', '=', 'en');
            });
        }

        $selects = [
            'tags.id',
            'tags.created_at',
        ];

        if ($hasTranslations) {
            $selects[] = 'tt_curr.name as current_name';
            $selects[] = 'tt_fa.name as name_fa';
            $selects[] = 'tt_en.name as name_en';
        }

        if (Schema::hasColumn('tags', 'name')) {
            $selects[] = 'tags.name as main_name';
        }

        return $query->select($selects)->orderByDesc('tags.created_at')->orderBy('tags.id');
    }

    private function decorate(Collection $rows, string $locale): Collection
    {
        $grid = $this->slugGrid ?? app(TagSlugGridPortInterface::class);
        $slugs = $grid->getForLocale($rows->pluck('id')->map(static fn ($id): string => (string) $id)->all(), $locale);

        return $rows->map(function ($row) use ($slugs) {
                $row->slug = $slugs[(string) $row->id] ?? null;
                $nameFa = isset($row->name_fa) && $row->name_fa !== null && trim((string) $row->name_fa) !== ''
                    ? trim((string) $row->name_fa)
                    : null;
                $nameEn = isset($row->name_en) && $row->name_en !== null && trim((string) $row->name_en) !== ''
                    ? trim((string) $row->name_en)
                    : null;
                $mainName = isset($row->main_name) && $row->main_name !== null && trim((string) $row->main_name) !== ''
                    ? trim((string) $row->main_name)
                    : null;
                $currName = isset($row->current_name) && $row->current_name !== null && trim((string) $row->current_name) !== ''
                    ? trim((string) $row->current_name)
                    : null;

                if ($nameFa !== null && $nameEn !== null && $nameFa !== $nameEn) {
                    $row->name = "{$nameFa} ({$nameEn})";
                } else {
                    $row->name = $nameFa ?: ($nameEn ?: ($currName ?: ($mainName ?: '—')));
                }

                $row->name_fa = $nameFa;
                $row->name_en = $nameEn;

                return $row;
            });
    }
}
