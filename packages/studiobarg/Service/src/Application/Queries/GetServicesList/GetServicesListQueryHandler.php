<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Queries\GetServicesList;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

class GetServicesListQueryHandler
{
    public function handle(GetServicesListQuery $query): LengthAwarePaginator
    {
        // استفاده از Eloquent فقط برای خواندن سریع (Read Model)
        $dbQuery = ServiceModel::query()
            ->select([
                'services.id',
                'services.category_id',
                'services.status',
                'services.created_at'
            ])
            ->with(['translations' => function ($q) use ($query) {
                // فقط ترجمه زبان درخواستی را می‌گیریم
                $q->where('locale', $query->locale);
            }]);

        // اعمال فیلتر دسته‌بندی
        if (!empty($query->categoryId)) {
            $dbQuery->where('services.category_id', $query->categoryId);
        }

        // اعمال جستجو در عنوان (در جدول ترجمه‌ها)
        if (!empty($query->search)) {
            $dbQuery->whereHas('translations', function (Builder $q) use ($query) {
                $q->where('title', 'LIKE', '%' . $query->search . '%')
                    ->where('locale', $query->locale);
            });
        }

        // اعمال فیلتر تگ‌ها (Polymorphic Relation)
        if (!empty($query->tagIds)) {
            $dbQuery->whereHas('tags', function (Builder $q) use ($query) {
                $q->whereIn('tags.id', $query->tagIds);
            });
        }

        // برگرداندن خروجی صفحه‌بندی شده (با ذکر نام جدول برای جلوگیری از Ambiguity)
        return $dbQuery->latest('services.created_at')->paginate($query->perPage);
    }
}
