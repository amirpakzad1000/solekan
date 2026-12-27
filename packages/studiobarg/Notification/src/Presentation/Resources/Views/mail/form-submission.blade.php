<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('notification::mail.submission_subject', ['form_name' => $form->name]) !== 'notification::mail.submission_subject' ? __('notification::mail.submission_subject', ['form_name' => $form->name]) : __('form::mail.submission_subject', ['form_name' => $form->name]) }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .submission-details {
            background-color: #fff;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
        }
        .field-row {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .field-row:last-child {
            border-bottom: none;
        }
        .field-label {
            font-weight: bold;
            color: #495057;
            margin-bottom: 5px;
        }
        .field-value {
            color: #6c757d;
        }
        .meta-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ __('notification::mail.new_submission_received') !== 'notification::mail.new_submission_received' ? __('notification::mail.new_submission_received') : __('form::mail.new_submission_received') }}</h2>
        <p><strong>{{ __('notification::mail.form_name') !== 'notification::mail.form_name' ? __('notification::mail.form_name') : __('form::mail.form_name') }}:</strong> {{ $form->name }}</p>
    </div>

    <div class="submission-details">
        <h3>{{ __('notification::mail.submission_details') !== 'notification::mail.submission_details' ? __('notification::mail.submission_details') : __('form::mail.submission_details') }}</h3>
        
        @foreach($formattedData as $label => $value)
            <div class="field-row">
                <div class="field-label">{{ $label }}:</div>
                <div class="field-value">
                    @if(is_array($value))
                        {{ implode(', ', $value) }}
                    @else
                        {{ $value ?? (__('notification::mail.no_value') !== 'notification::mail.no_value' ? __('notification::mail.no_value') : __('form::mail.no_value')) }}
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="meta-info">
        <p><strong>{{ __('notification::mail.submitted_at') !== 'notification::mail.submitted_at' ? __('notification::mail.submitted_at') : __('form::mail.submitted_at') }}:</strong> {{ $submission->created_at->format('Y-m-d H:i:s') }}</p>
        @if($submission->user)
            <p><strong>{{ __('notification::mail.submitted_by') !== 'notification::mail.submitted_by' ? __('notification::mail.submitted_by') : __('form::mail.submitted_by') }}:</strong> {{ $submission->user->name }} ({{ $submission->user->email }})</p>
        @else
            <p><strong>{{ __('notification::mail.submitted_by') !== 'notification::mail.submitted_by' ? __('notification::mail.submitted_by') : __('form::mail.submitted_by') }}:</strong> {{ __('notification::mail.guest_user') !== 'notification::mail.guest_user' ? __('notification::mail.guest_user') : __('form::mail.guest_user') }}</p>
        @endif
        @if($submission->ip_address)
            <p><strong>{{ __('notification::mail.ip_address') !== 'notification::mail.ip_address' ? __('notification::mail.ip_address') : __('form::mail.ip_address') }}:</strong> {{ $submission->ip_address }}</p>
        @endif
    </div>
</body>
</html>

