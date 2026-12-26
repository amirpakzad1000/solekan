<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Studiobarg\Tag\Domain\Ports\TaggableResolverInterface;

final class EloquentTaggableResolver implements TaggableResolverInterface
{
    /**
     * @var array<string, string>
     */
    private array $registry = [];

    public function __construct()
    {
        $this->loadFromConfig();
    }

    public function register(string $alias, string $modelClass): void
    {
        if (!preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $alias) || !is_subclass_of($modelClass, Model::class)) {
            throw new InvalidArgumentException('Taggable registration requires a stable alias and an Eloquent model.');
        }
        $existing = Relation::getMorphedModel($alias);
        if (($existing !== null && $existing !== $modelClass)
            || (isset($this->registry[$alias]) && $this->registry[$alias] !== $modelClass)) {
            throw new InvalidArgumentException('Taggable alias already belongs to another model.');
        }

        $this->registry[$alias] = $modelClass;
        Relation::morphMap([$alias => $modelClass]);
    }

    public function isAllowed(string $type): bool
    {
        return $this->resolveModelClass($type) !== null;
    }

    public function resolveModelClass(string $type): ?string
    {
        return $this->registry[$type] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function morphMap(): array
    {
        $map = [];
        foreach ($this->registry as $alias => $class) {
            if (class_exists($class)) {
                $map[$alias] = $class;
            }
        }

        return $map;
    }

    private function loadFromConfig(): void
    {
        foreach ((array) config('tag.taggables', []) as $alias => $class) {
            if (is_string($alias) && is_string($class) && is_subclass_of($class, Model::class)) {
                $this->register($alias, $class);
            }
        }
    }
}
