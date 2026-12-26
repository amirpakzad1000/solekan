<?php

namespace Studiobarg\Article\Domain\Interfaces;

interface SpecialOfferProvider
{
    public function getOffersForArticle(string $articleId): array;
}

