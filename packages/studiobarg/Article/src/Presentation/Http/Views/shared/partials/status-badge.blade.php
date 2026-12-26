{{-- Status Badge Partial --}}
@php
    $statusValue = $status ?? ($article->status ?? 'draft');
    $statusLabels = [
        'draft' => ['text' => 'پیش‌نویس', 'class' => 'secondary'],
        'published' => ['text' => 'منتشر شده', 'class' => 'success'],
        'pending' => ['text' => 'در انتظار بررسی', 'class' => 'warning'],
        'scheduled' => ['text' => 'زمان‌بندی شده', 'class' => 'info'],
        'archived' => ['text' => 'بایگانی شده', 'class' => 'secondary'],
        'rejected' => ['text' => 'رد شده', 'class' => 'danger'],
    ];
    $statusInfo = $statusLabels[$statusValue] ?? ['text' => 'نامشخص', 'class' => 'secondary'];
@endphp

<span class="badge badge-{{ $statusInfo['class'] }}">
    {{ $statusInfo['text'] }}
</span>

