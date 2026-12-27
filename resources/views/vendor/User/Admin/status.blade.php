@php
    $state = ['active' => ['فعال', 'success'], 'inactive' => ['غیرفعال', 'warning'], 'ban' => ['مسدود', 'danger']][$value] ?? ['نامشخص', 'secondary'];
@endphp
<span class="badge bg-{{ $state[1] }}">{{ $state[0] }}</span>
