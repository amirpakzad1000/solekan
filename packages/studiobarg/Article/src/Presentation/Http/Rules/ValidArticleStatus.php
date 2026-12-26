<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Rules;

use Illuminate\Contracts\Validation\Rule;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;

class ValidArticleStatus implements Rule
{
    public function passes($attribute, $value): bool
    {
        try {
            ArticleStatus::fromString($value);
            return true;
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }

    public function message(): string
    {
        return 'وضعیت مقاله نامعتبر است.';
    }
}
