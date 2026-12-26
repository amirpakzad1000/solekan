<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

/** Owns explicit editorial relationships; never persists automatic suggestions. */
final class ArticleContentLinks
{
    public static function available(): bool
    {
        return (bool) config('article.host_content_links', false)
            && class_exists(ServiceModel::class) && class_exists(PortfolioModel::class)
            && Schema::hasTable('article_service') && Schema::hasTable('article_portfolio');
    }

    /** Null leaves a relation untouched; an explicit empty list removes it. */
    public function sync(string $articleId, ?array $serviceIds, ?array $portfolioIds): void
    {
        if ($serviceIds === null && $portfolioIds === null) {
            return;
        }
        if (!self::available()) {
            throw new \LogicException('Article content links require the enabled Service/Portfolio integration and its migrations.');
        }

        DB::transaction(function () use ($articleId, $serviceIds, $portfolioIds) {
            ArticleModel::query()->whereKey($articleId)->lockForUpdate()->firstOrFail();
            foreach ([
                ['article_service', 'service_id', $serviceIds],
                ['article_portfolio', 'portfolio_id', $portfolioIds],
            ] as [$table, $column, $ids]) {
                if ($ids === null) {
                    continue;
                }

                $ids = array_values(array_unique($ids));
                if (count($ids) > 10) {
                    throw new \InvalidArgumentException('Choose at most ten related items of each kind.');
                }

                // Preserve unchanged rows. The foreign keys protect against deleted targets.
                DB::table($table)->where('article_id', $articleId)->whereNotIn($column, $ids)->delete();
                $current = DB::table($table)->where('article_id', $articleId)->pluck($column)->all();
                $newIds = array_diff($ids, $current);
                if ($newIds !== []) {
                    DB::table($table)->insert(array_map(
                        fn ($id) => ['article_id' => $articleId, $column => $id],
                        array_values($newIds)
                    ));
                }
            }
        });
    }

    /** Admin selector data; draft targets can be planned but never appear publicly. */
    public function editorOptions(?string $articleId = null): ?array
    {
        if (!self::available()) {
            return null;
        }

        $label = static function ($model): string {
            $title = $model->translations->firstWhere('locale', 'fa')?->title
                ?: $model->translations->firstWhere('locale', 'en')?->title;
            return trim((string) ($title ?: ($model instanceof PortfolioModel ? $model->title : null))) ?: (string) $model->id;
        };

        // Keep soft-deleted existing selections visible so saving another field cannot
        // silently remove a relationship. They remain excluded from public reads.
        $selected = static fn ($table, $column) => $articleId
            ? DB::table($table)->where('article_id', $articleId)->pluck($column)->all()
            : [];
        $services = $selected('article_service', 'service_id');
        $portfolios = $selected('article_portfolio', 'portfolio_id');

        return [
            'serviceOptions' => ServiceModel::withTrashed()->with('translations')
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereIn('id', $services))
                ->get()->mapWithKeys(fn ($model) => [$model->id => $label($model) . ($model->trashed() ? ' (حذف شده)' : '')])->sort()->all(),
            'portfolioOptions' => PortfolioModel::withTrashed()->with('translations')
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereIn('id', $portfolios))
                ->get()->mapWithKeys(fn ($model) => [$model->id => $label($model) . ($model->trashed() ? ' (حذف شده)' : '')])->sort()->all(),
            'selectedServices' => $services,
            'selectedPortfolios' => $portfolios,
        ];
    }
}
