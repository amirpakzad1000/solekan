<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;

class IncrementArticleViewsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly string $articleId
    ) {
        $this->onQueue(config('article.queues.increment_views', 'default'));
    }

    public function handle(ArticleRepositoryInterface $repository): void
    {
        // افزایش اتمیک تعداد بازدید در دیتابیس بدون لود کردن مدل کامل
        $repository->incrementViews($this->articleId);

        // نکته مهم: دستورات پاکسازی کش (Cache::forget) از اینجا حذف شدند!
        // محتوای استاتیک مقاله با تغییر تعداد بازدید تغییر نمی‌کند و کش نباید بی‌دلیل باطل شود.
    }
}