<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;

final class ListNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'unread_only' => ['sometimes', 'boolean'],
            'recipient_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'channel' => ['sometimes', 'nullable', 'string', Rule::in(NotificationChannel::all())],
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in([
                    NotificationStatus::PENDING,
                    NotificationStatus::QUEUED,
                    NotificationStatus::SENT,
                    NotificationStatus::FAILED,
                    NotificationStatus::READ,
                ]),
            ],
        ];
    }
}
