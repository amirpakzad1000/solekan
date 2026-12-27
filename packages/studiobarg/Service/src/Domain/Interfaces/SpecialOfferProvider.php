<?php

namespace Studiobarg\Service\Domain\Interfaces;

interface SpecialOfferProvider
{
    public function getOffersForService(string $articleId): array;
}

