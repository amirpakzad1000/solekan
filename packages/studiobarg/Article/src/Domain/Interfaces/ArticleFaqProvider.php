<?php

namespace Studiobarg\Article\Domain\Interfaces;

interface ArticleFaqProvider
{
    public function getFaqs(string $articleId, ?string $locale = null): array;
}

