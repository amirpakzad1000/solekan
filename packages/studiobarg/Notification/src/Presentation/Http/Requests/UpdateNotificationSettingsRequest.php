<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

final class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $channelKeys = NotificationChannel::all();

        return [
            'channel_preferences' => [
                'required',
                'array',
                function (string $attribute, mixed $value, \Closure $fail) use ($channelKeys): void {
                    if (! is_array($value)) {
                        return;
                    }

                    foreach (array_keys($value) as $key) {
                        if (! in_array($key, $channelKeys, true)) {
                            $fail("Invalid channel preference key [{$key}].");
                        }
                    }
                },
            ],
            'channel_preferences.*' => ['required', 'boolean'],
        ];
    }
}
