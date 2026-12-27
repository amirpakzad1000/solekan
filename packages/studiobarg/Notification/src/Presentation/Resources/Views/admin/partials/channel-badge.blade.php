@php
    $channel = $channel ?? 'database';
    $map = [
        'database' => 'dark',
        'email' => 'primary',
        'sms' => 'warning',
    ];
    $labels = [
        'database' => 'پایگاه‌داده',
        'email' => 'ایمیل',
        'sms' => 'پیامک',
    ];
    $class = $map[$channel] ?? 'secondary';
    $label = $labels[$channel] ?? $channel;
@endphp
<span class="badge bg-{{ $class }}">{{ $label }}</span>
