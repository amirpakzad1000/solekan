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

class BulkGenerateSlugJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param list<string|int> $modelIds
     */
    public function __construct(
        public readonly string $modelType,
        public readonly array $modelIds,
        public readonly string $locale,
        public readonly string $patternType = 'default',
    ) {}

    public function handle(SlugServiceInterface $service): void
    {
        foreach ($this->modelIds as $modelId) {
            try {
                $model = app($this->modelType)::find($modelId);

                if (!$model) {
                    continue;
                }

                $service->generate(new SlugDTO(
                    source: (string) ($model->title ?? $model->name ?? (string) $modelId),
                    locale: $this->locale,
                    modelType: $this->modelType,
                    modelId: (string) $modelId,
                    patternType: $this->patternType,
                ));
            } catch (\Throwable $e) {
                logger()->error("BulkGenerateSlug failed for {$this->modelType}:{$modelId}", [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
