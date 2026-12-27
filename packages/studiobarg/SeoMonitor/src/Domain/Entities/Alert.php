<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Entities;

use DateTimeImmutable;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;

final class Alert
{
    private function __construct(
        private readonly string $id,
        private readonly AlertType $type,
        private readonly AlertSeverity $severity,
        private readonly string $message,
        private readonly array $metadata,
        private readonly DateTimeImmutable $detectedAt,
        private readonly ?string $seoableType = null,
        private readonly ?string $seoableId = null
    ) {
    }

    public static function create(
        string $id,
        AlertType $type,
        AlertSeverity $severity,
        string $message,
        array $metadata = [],
        ?string $seoableType = null,
        ?string $seoableId = null,
        ?DateTimeImmutable $detectedAt = null
    ): self {
        return new self(
            id: $id,
            type: $type,
            severity: $severity,
            message: $message,
            metadata: $metadata,
            detectedAt: $detectedAt ?? new DateTimeImmutable(),
            seoableType: $seoableType,
            seoableId: $seoableId
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function type(): AlertType
    {
        return $this->type;
    }

    public function severity(): AlertSeverity
    {
        return $this->severity;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function metadata(): array
    {
        return $this->metadata;
    }

    public function detectedAt(): DateTimeImmutable
    {
        return $this->detectedAt;
    }

    public function seoableType(): ?string
    {
        return $this->seoableType;
    }

    public function seoableId(): ?string
    {
        return $this->seoableId;
    }
}
