<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;

class GenerateSlugJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(
        public readonly SlugDTO $dto,
    ) {}

    public function handle(SlugServiceInterface $service): void
    {
        $service->generate($this->dto);
    }

    public function failed(\Throwable $exception): void
    {
        logger()->error('GenerateSlugJob failed', [
            'dto' => $this->dto,
            'error' => $exception->getMessage(),
        ]);
    }
}
