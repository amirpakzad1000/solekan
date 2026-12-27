<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

final class NotificationPayload
{
    private readonly string $title;

    private readonly string $body;

    /** @var array<string, mixed> */
    private readonly array $data;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $title,
        string $body,
        array $data = [],
    ) {
        $trimmedTitle = trim($title);
        $trimmedBody = trim($body);

        if ($trimmedTitle === '') {
            throw new InvalidArgumentException('Notification title cannot be empty.');
        }

        if (mb_strlen($trimmedTitle) > 255) {
            throw new InvalidArgumentException('Notification title cannot exceed 255 characters.');
        }

        if ($trimmedBody === '') {
            throw new InvalidArgumentException('Notification body cannot be empty.');
        }

        $this->title = $trimmedTitle;
        $this->body = $trimmedBody;
        $this->data = $data;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data;
    }

    /** @return array{title: string, body: string, data: array<string, mixed>} */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
        ];
    }
}
