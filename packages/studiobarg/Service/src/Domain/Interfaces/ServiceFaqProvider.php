<?php

namespace Studiobarg\Service\Domain\Interfaces;

interface ServiceFaqProvider
{
    public function getFaqs(string $articleId): array;
}

