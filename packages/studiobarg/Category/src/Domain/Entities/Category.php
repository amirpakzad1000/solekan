<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Entities;

use DomainException;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class Category
{
    private string $id;
    private ?string $parentId;
    private bool $isActive;
    private Context $context;
    private int $childrenCount = 0;
    private int $relatedItemsCount = 0;

    /** @var list<object> */
    private array $domainEvents = [];

    private function __construct(
        string $id,
        Context $context,
        ?string $parentId,
        bool $isActive
    ) {
        if ($parentId !== null && $id === $parentId) {
            throw CycleDetectedException::selfParent($id);
        }

        $this->id = $id;
        $this->context = $context;
        $this->parentId = $parentId;
        $this->isActive = $isActive;
    }

    public static function create(
        string $id,
        Context $context,
        ?string $parentId,
        bool $isActive = true
    ): self {
        $category = new self(
            id: $id,
            context: $context,
            parentId: $parentId,
            isActive: $isActive
        );

        $category->recordEvent(
            new CategoryCreated(
                categoryId: $id,
                context: $context,
                parentId: $parentId,
                isActive: $isActive
            )
        );

        return $category;
    }

    public static function reconstitute(
        string $id,
        Context $context,
        ?string $parentId,
        bool $isActive
    ): self {
        return new self($id, $context, $parentId, $isActive);
    }

    public function delete(): void
    {
        if ($this->hasChildren()) {
            throw new DomainException(
                "Cannot delete category: it has {$this->childrenCount} child categories"
            );
        }

        if ($this->hasRelatedItems()) {
            throw new DomainException(
                "Cannot delete category: it has {$this->relatedItemsCount} related items"
            );
        }

        $this->recordEvent(
            new CategoryDeleted(
                categoryId: $this->id,
                context: $this->context
            )
        );
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    /**
     * @param list<string> $descendantIds
     */
    public function changeParent(?string $parentId, array $descendantIds = []): void
    {
        if ($parentId !== null) {
            if ($this->id === $parentId) {
                throw CycleDetectedException::selfParent($this->id);
            }

            if (in_array($parentId, $descendantIds, true)) {
                throw CycleDetectedException::descendantAsParent($this->id, $parentId);
            }
        }

        $this->parentId = $parentId;
    }

    public function changeContext(Context $context): void
    {
        $this->context = $context;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getContext(): Context
    {
        return $this->context;
    }

    public function getParentId(): ?string
    {
        return $this->parentId;
    }

    public function hasChildren(): bool
    {
        return $this->childrenCount > 0;
    }

    public function hasRelatedItems(): bool
    {
        return $this->relatedItemsCount > 0;
    }

    public function getChildrenCount(): int
    {
        return $this->childrenCount;
    }

    public function getRelatedItemsCount(): int
    {
        return $this->relatedItemsCount;
    }

    public function canBeDeleted(): bool
    {
        return !$this->hasChildren() && !$this->hasRelatedItems();
    }

    public function setChildrenCount(int $count): void
    {
        $this->childrenCount = max(0, $count);
    }

    public function setRelatedItemsCount(int $count): void
    {
        $this->relatedItemsCount = max(0, $count);
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /**
     * @return list<object>
     */
    public function pullEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
