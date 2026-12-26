<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Category\Domain\Ports\CategoryUsageReaderInterface;

final class ConfiguredCategoryUsageReader implements CategoryUsageReaderInterface
{
    public function counts(array $categoryIds): array
    {
        $counts = [];
        if ($categoryIds === []) {
            return $counts;
        }

        foreach ((array) config('category.usage_sources', []) as $table => $column) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            // Query only trusted host configuration; missing columns fail rather than allow unsafe deletion.
            foreach (array_chunk(array_values(array_unique($categoryIds)), 500) as $ids) {
                $rows = DB::table($table)->whereIn($column, $ids)
                    ->select($column)->selectRaw('COUNT(*) as aggregate')
                    ->groupBy($column)->pluck('aggregate', $column);

                foreach ($rows as $id => $count) {
                    $counts[$id] = ($counts[$id] ?? 0) + (int) $count;
                }
            }
        }

        return $counts;
    }
}
