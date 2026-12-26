<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

use Studiobarg\Seo\Application\DTOs\ContentSeoState;

final readonly class ArticleHealthReport
{
    /** @param list<array{key:string,weight:int,passed:?bool}> $checks */
    public function __construct(
        public string $articleId,
        public string $locale,
        public string $title,
        public string $translationStatus,
        public ?int $score,
        public array $checks,
        public ArticleBodyFacts $body,
        public ?ContentSeoState $seo,
        public bool $reviewDue,
        public ?string $lastModified,
    ) {}
}
