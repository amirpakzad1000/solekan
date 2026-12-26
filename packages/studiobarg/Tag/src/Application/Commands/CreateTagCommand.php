<?php


declare(strict_types=1);

namespace Studiobarg\Tag\Application\Commands;

final class CreateTagCommand
{
    public function __construct(
        public readonly array $translations
    )
    {
    }
}