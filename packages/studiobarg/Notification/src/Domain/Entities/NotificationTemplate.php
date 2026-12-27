<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Entities;

use DateTimeImmutable;
use DomainException;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

final class NotificationTemplate
{
    private function __construct(
        private readonly string $id,
        private string $code,
        private NotificationChannel $channel,
        private ?string $titleTemplate,
        private string $bodyTemplate,
        private bool $isActive,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {}

    public static function create(
        string $id,
        string $code,
        NotificationChannel $channel,
        string $bodyTemplate,
        ?string $titleTemplate = null,
        bool $isActive = true,
    ): self {
        $code = trim($code);
        $bodyTemplate = trim($bodyTemplate);

        if ($code === '') {
            throw new DomainException('Template code cannot be empty.');
        }

        if ($bodyTemplate === '') {
            throw new DomainException('Template body cannot be empty.');
        }

        $now = new DateTimeImmutable();

        return new self(
            id: $id,
            code: $code,
            channel: $channel,
            titleTemplate: $titleTemplate !== null && trim($titleTemplate) !== ''
                ? trim($titleTemplate)
                : null,
            bodyTemplate: $bodyTemplate,
            isActive: $isActive,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    public function activate(): void
    {
        $this->isActive = true;
        $this->touch();
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->touch();
    }

    public function updateContent(?string $titleTemplate, string $bodyTemplate): void
    {
        $bodyTemplate = trim($bodyTemplate);

        if ($bodyTemplate === '') {
            throw new DomainException('Template body cannot be empty.');
        }

        $this->titleTemplate = $titleTemplate !== null && trim($titleTemplate) !== ''
            ? trim($titleTemplate)
            : null;
        $this->bodyTemplate = $bodyTemplate;
        $this->touch();
    }

    public function rename(string $code): void
    {
        $code = trim($code);

        if ($code === '') {
            throw new DomainException('Template code cannot be empty.');
        }

        $this->code = $code;
        $this->touch();
    }

    public function changeChannel(NotificationChannel $channel): void
    {
        $this->channel = $channel;
        $this->touch();
    }

    public function setActive(bool $isActive): void
    {
        $this->isActive = $isActive;
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getChannel(): NotificationChannel
    {
        return $this->channel;
    }

    public function getTitleTemplate(): ?string
    {
        return $this->titleTemplate;
    }

    public function getBodyTemplate(): string
    {
        return $this->bodyTemplate;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function reconstitute(
        string $id,
        string $code,
        NotificationChannel $channel,
        ?string $titleTemplate,
        string $bodyTemplate,
        bool $isActive,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            id: $id,
            code: $code,
            channel: $channel,
            titleTemplate: $titleTemplate,
            bodyTemplate: $bodyTemplate,
            isActive: $isActive,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }
}
