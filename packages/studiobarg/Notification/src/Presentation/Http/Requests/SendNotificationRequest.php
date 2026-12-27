<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

final class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hasTemplate = filled($this->input('template_code'));

        return [
            'recipient_id' => ['required', 'string', 'max:64'],
            'template_code' => ['nullable', 'string', 'max:100'],
            'title' => [$hasTemplate ? 'nullable' : 'required', 'string', 'max:255'],
            'body' => [$hasTemplate ? 'nullable' : 'required', 'string'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['required', 'string', Rule::in(NotificationChannel::all())],
            'data' => ['nullable', 'array'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9]{8,15}$/'],
        ];
    }
}
