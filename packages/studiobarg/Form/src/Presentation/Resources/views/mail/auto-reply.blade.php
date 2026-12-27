<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('form::form.auto_reply_subject', ['form' => $form?->name ?? '']) }}</title>
</head>
<body style="font-family: sans-serif; color: #1f2937;">
    <p>{{ __('form::form.auto_reply_body', ['form' => $form?->getNameForLocale((string) ($submission->locale ?? 'fa')) ?? '']) }}</p>
</body>
</html>
