<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Support\Facades\DB;
use Studiobarg\Page\Domain\Repositories\PageFaqRepositoryInterface;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageFaqItemModel;

final class EloquentPageFaqRepository implements PageFaqRepositoryInterface
{
    public function listByPageAndLocale(string $pageId, string $locale): array
    {
        $rows = PageFaqItemModel::query()
            ->where('page_id', $pageId)
            ->where('locale', $locale)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($rows as $m) {
            $out[] = [
                'question' => $m->question,
                'answer' => $m->answer ?? '',
            ];
        }
        return $out;
    }

    public function replaceAll(string $pageId, string $locale, array $items): void
    {
        DB::transaction(function () use ($pageId, $locale, $items): void {
            PageFaqItemModel::query()
                ->where('page_id', $pageId)
                ->where('locale', $locale)
                ->delete();

            foreach ($items as $order => $item) {
                PageFaqItemModel::create([
                    'page_id' => $pageId,
                    'locale' => $locale,
                    'question' => $item['question'],
                    'answer' => $item['answer'] ?? '',
                    'sort_order' => $order,
                ]);
            }
        });
    }
}
