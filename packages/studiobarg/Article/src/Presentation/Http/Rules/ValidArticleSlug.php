<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Rules;

use Illuminate\Contracts\Validation\Rule;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;

class ValidArticleSlug implements Rule
{
    public function __construct(
        private ?int $ignoreId = null
    ) {
    }

    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        $repository = app(ArticleRepositoryInterface::class);
        return !$repository->slugExists($value, $this->ignoreId);
    }

    public function message(): string
    {
        return 'این نامک (Slug) قبلاً استفاده شده است.';
    }
}
