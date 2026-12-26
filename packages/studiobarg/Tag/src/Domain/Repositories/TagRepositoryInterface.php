<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Repositories;

use Studiobarg\Tag\Domain\Entities\Tag;

interface TagRepositoryInterface
{
    public function save(Tag $tag): void;

    public function findById(string $id): ?Tag;

    public function delete(string $id): void;
}