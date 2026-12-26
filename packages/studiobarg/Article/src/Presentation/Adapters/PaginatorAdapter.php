<?php

namespace Studiobarg\Article\Presentation\Adapters;

use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Studiobarg\Article\Domain\Entities\Article;

class PaginatorAdapter
{
    public static function toLaravelPaginator(PaginatedResult $result): LengthAwarePaginator
    {
        $items = [];
        foreach ($result->getItems() as $item) {
            // اگر از ReadModel آمده و قبلاً DTO شده است، همان را برگردان
            if ($item instanceof ArticleDTO) {
                $items[] = $item;
            }
            // اگر از کدهای قدیمی/ریپازیتوری آمده و موجودیت دامنه است، آن را تبدیل کن
            elseif ($item instanceof Article) {
                $items[] = ArticleDTO::fromEntity($item);
            } else {
                $items[] = $item;
            }
        }

        return new LengthAwarePaginator(
            $items,
            $result->getTotal(),
            $result->getPerPage(),
            $result->getCurrentPage(),
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }
}
