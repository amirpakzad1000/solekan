<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Entities;

/**
 * Domain Entity: FormSubmission
 * 
 * Pure domain representation of a Form Submission.
 * No Eloquent dependencies.
 */
class FormSubmission
{
    public function __construct(
        public readonly string $id,
        public readonly string $formId,
        public readonly ?string $userId = null,
        public readonly array $data = [],
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly bool $isRead = false,
        public readonly ?\DateTimeInterface $readAt = null,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'form_id' => $this->formId,
            'user_id' => $this->userId,
            'data' => $this->data,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'is_read' => $this->isRead,
            'read_at' => $this->readAt?->format('Y-m-d H:i:s'),
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}

