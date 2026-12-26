<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;

final class ArticleContentLinkRules
{
    public static function rules(?string $articleId = null): array
    {
        if (!ArticleContentLinks::available()) {
            return [
                'related_content_present' => ['prohibited'],
                'related_service_ids' => ['prohibited'],
                'related_portfolio_ids' => ['prohibited'],
            ];
        }

        $rules = [
            'related_content_present' => ['required_with:related_service_ids,related_portfolio_ids', 'in:1'],
            'related_service_ids' => ['sometimes', 'array', 'max:10'],
            'related_portfolio_ids' => ['sometimes', 'array', 'max:10'],
        ];
        foreach ([
            ['related_service_ids', 'services', 'article_service', 'service_id'],
            ['related_portfolio_ids', 'portfolios', 'article_portfolio', 'portfolio_id'],
        ] as [$field, $table, $pivot, $column]) {
            $existing = $articleId ? DB::table($pivot)->where('article_id', $articleId)->pluck($column)->all() : [];
            $rules[$field . '.*'] = ['required', 'uuid', 'distinct', Rule::exists($table, 'id')
                ->where(fn ($query) => $query->where(fn ($criteria) => $criteria
                    ->whereNull('deleted_at')->orWhereIn('id', $existing)))];
        }
        return $rules;
    }
}
