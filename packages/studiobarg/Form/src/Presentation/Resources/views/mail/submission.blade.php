<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('form::form.submission_mail_subject', ['form' => $form?->name ?? '']) }}</title>
</head>
<body style="font-family: sans-serif; color: #1f2937;">
    <h2>{{ __('form::form.submission_mail_heading', ['form' => $form?->name ?? '']) }}</h2>
    <table cellpadding="6" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%; max-width: 640px;">
        <tbody>
            @foreach($formattedData as $label => $value)
                <tr>
                    <th align="left" style="background: #f9fafb; width: 35%;">{{ $label }}</th>
                    <td>
                        @if(is_array($value))
                            {{ implode(', ', array_map(static fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)) }}
                        @elseif($value !== null && $value !== '')
                            {{ $value }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="font-size: 12px; color: #6b7280; margin-top: 16px;">
        IP: {{ $submission->ip_address }} | {{ $submission->created_at?->format('Y-m-d H:i:s') }}
    </p>
</body>
</html>
