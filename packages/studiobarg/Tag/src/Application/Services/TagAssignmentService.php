<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Studiobarg\Tag\Domain\Ports\TaggableModelInterface;
use Studiobarg\Tag\Domain\Ports\TaggableResolverInterface;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

/** Application-level API; callers authorize access to their own content before using it. */
final readonly class TagAssignmentService
{
    public function __construct(
        private TaggableResolverInterface $resolver,
        private TagCacheManager $cache,
    ) {}

    /** @param list<string> $tagIds */
    public function sync(string $type, string|int $targetId, array $tagIds): void
    {
        $model = $this->model($type);
        $max = max(1, min(1000, (int) config('tag.max_assignment_tags', 500)));
        if (count($tagIds) > $max) {
            throw new InvalidArgumentException('Too many tags for one content item.');
        }
        foreach ($tagIds as $id) {
            if (!is_string($id) || !Str::isUuid($id)) {
                throw new InvalidArgumentException('Tag IDs must be UUID strings.');
            }
        }
        $ids = array_values(array_unique($tagIds));
        $connection = $model->getConnection();

        $connection->transaction(function () use ($model, $targetId, $ids, $connection): void {
            /** @var Model&TaggableModelInterface $target */
            $target = $model->newQuery()->lockForUpdate()->findOrFail($targetId);
            if ($ids !== [] && TagModel::query()->whereKey($ids)->count() !== count($ids)) {
                throw new InvalidArgumentException('One or more tags do not exist.');
            }
            $changes = $target->tags()->sync($ids);
            if ($changes['attached'] !== [] || $changes['detached'] !== [] || $changes['updated'] !== []) {
                $connection->afterCommit(fn () => $this->cache->invalidateLists());
            }
        });
    }

    /** @return list<string> */
    public function ids(string $type, string|int $targetId): array
    {
        $target = $this->model($type)->newQuery()->findOrFail($targetId);
        return $target->tags()->orderBy('tags.id')->pluck('tags.id')->map(static fn ($id): string => (string) $id)->all();
    }

    private function model(string $type): Model&TaggableModelInterface
    {
        $class = $this->resolver->resolveModelClass($type);
        if ($class === null || !is_subclass_of($class, Model::class) || !is_subclass_of($class, TaggableModelInterface::class)) {
            throw new InvalidArgumentException('Content type is not registered for shared tag assignments.');
        }
        $model = new $class();
        if ($model->getMorphClass() !== $type || $model->getConnection() !== (new TagModel())->getConnection()) {
            throw new InvalidArgumentException('Tag assignments require a stable morph alias and a shared database connection.');
        }
        return $model;
    }
}
