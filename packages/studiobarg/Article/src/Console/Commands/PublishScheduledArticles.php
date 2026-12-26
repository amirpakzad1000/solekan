<?php

declare(strict_types=1);

namespace Studiobarg\Article\Console\Commands;

use Illuminate\Console\Command;
use Studiobarg\Article\Application\Services\ArticleLifecycle;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

final class PublishScheduledArticles extends Command
{
    protected $signature = 'article:publish-scheduled';
    protected $description = 'Publish approved articles whose scheduled time is due';

    public function handle(ArticleLifecycle $lifecycle): int
    {
        $published = 0;
        $failed = 0;
        ArticleModel::query()->where('status', 'scheduled')->where('scheduled_at', '<=', now())
            ->select('id')->chunkById(100, function ($articles) use ($lifecycle, &$published, &$failed) {
                foreach ($articles as $article) {
                    try {
                        if ($lifecycle->publishDue((string) $article->id)) {
                            $published++;
                        }
                    } catch (\Throwable $exception) {
                        report($exception);
                        $failed++;
                    }
                }
            });
        $this->info("Published: {$published}; errors: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
