@php
    $status = $status ?? 'pending';
    $map = [
        'pending' => 'secondary',
        'queued' => 'info',
        'sent' => 'success',
        'failed' => 'danger',
        'read' => 'primary',
    ];
    $labels = [
        'pending' => 'در انتظار',
        'queued' => 'در صف',
        'sent' => 'ارسال‌شده',
        'failed' => 'ناموفق',
        'read' => 'خوانده‌شده',
    ];
    $class = $map[$status] ?? 'secondary';
    $label = $labels[$status] ?? $status;
@endphp
<span class="badge bg-{{ $class }}">{{ $label }}</span>
