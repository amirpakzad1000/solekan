@extends(config('notification.admin_layout') ?: 'notification::admin.layouts.app')

@section('title', 'مدیریت اعلان‌ها')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">لیست اعلان‌ها</h4>
                    <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> ارسال اعلان جدید
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form method="GET" action="{{ route('admin.notifications.index') }}" class="row g-2 mb-4">
                        <div class="col-md-3">
                            <input type="text"
                                   name="recipient_id"
                                   value="{{ $filters['recipient_id'] ?? '' }}"
                                   class="form-control form-control-sm"
                                   placeholder="شناسه گیرنده">
                        </div>
                        <div class="col-md-2">
                            <select name="channel" class="form-select form-select-sm">
                                <option value="">همه کانال‌ها</option>
                                @foreach($channels as $channel)
                                    <option value="{{ $channel }}" @selected(($filters['channel'] ?? '') === $channel)>
                                        {{ $channel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-select form-select-sm">
                                <option value="">همه وضعیت‌ها</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-funnel"></i> فیلتر
                            </button>
                            <a href="{{ route('admin.notifications.index') }}" class="btn btn-sm btn-outline-secondary">
                                پاک کردن
                            </a>
                        </div>
                    </form>

                    @if($notifications->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>عنوان</th>
                                        <th>گیرنده</th>
                                        <th>کانال</th>
                                        <th>وضعیت</th>
                                        <th>تاریخ ایجاد</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($notifications as $notification)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.notifications.show', $notification->id) }}" class="text-decoration-none">
                                                    {{ \Illuminate\Support\Str::limit($notification->title, 48) }}
                                                </a>
                                            </td>
                                            <td>
                                                <code class="small">{{ \Illuminate\Support\Str::limit($notification->recipientId, 13, '…') }}</code>
                                            </td>
                                            <td>
                                                @include('Notification::admin.partials.channel-badge', ['channel' => $notification->channel])
                                            </td>
                                            <td>
                                                @include('Notification::admin.partials.status-badge', ['status' => $notification->status])
                                            </td>
                                            <td>
                                                {{ $notification->createdAt ? \Illuminate\Support\Carbon::parse($notification->createdAt)->format('Y-m-d H:i') : '—' }}
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.notifications.show', $notification->id) }}"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> جزئیات
                                                </a>
                                                @if($notification->status === 'failed')
                                                    <form action="{{ route('admin.notifications.retry', $notification->id) }}"
                                                          method="POST"
                                                          class="d-inline"
                                                          onsubmit="return confirm('ارسال مجدد این اعلان؟')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                                            <i class="bi bi-arrow-repeat"></i> تلاش مجدد
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-center mt-3">
                            {{ $notifications->links() }}
                        </div>
                    @else
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> هیچ اعلانی یافت نشد.
                            <a href="{{ route('admin.notifications.create') }}" class="alert-link">ارسال اعلان جدید</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
