@extends(config('notification.admin_layout') ?: 'notification::admin.layouts.app')

@section('title', 'جزئیات اعلان')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">جزئیات اعلان</h4>
                    <div class="d-flex gap-2">
                        @if($notification->status === 'failed')
                            <form action="{{ route('admin.notifications.retry', $notification->id) }}"
                                  method="POST"
                                  onsubmit="return confirm('ارسال مجدد این اعلان؟')">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-sm">
                                    <i class="bi bi-arrow-repeat"></i> تلاش مجدد
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('admin.notifications.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-right"></i> بازگشت
                        </a>
                    </div>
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

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <tbody>
                                <tr>
                                    <th width="200" class="bg-light">شناسه</th>
                                    <td><code>{{ $notification->id }}</code></td>
                                </tr>
                                <tr>
                                    <th class="bg-light">گیرنده</th>
                                    <td><code>{{ $notification->recipientId }}</code></td>
                                </tr>
                                <tr>
                                    <th class="bg-light">عنوان</th>
                                    <td>{{ $notification->title }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">متن</th>
                                    <td style="white-space: pre-wrap;">{{ $notification->body }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">کانال</th>
                                    <td>
                                        @include('Notification::admin.partials.channel-badge', ['channel' => $notification->channel])
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">وضعیت</th>
                                    <td>
                                        @include('Notification::admin.partials.status-badge', ['status' => $notification->status])
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">تاریخ ایجاد</th>
                                    <td>{{ $notification->createdAt ? \Illuminate\Support\Carbon::parse($notification->createdAt)->format('Y-m-d H:i:s') : '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">زمان صف</th>
                                    <td>{{ $notification->queuedAt ? \Illuminate\Support\Carbon::parse($notification->queuedAt)->format('Y-m-d H:i:s') : '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">زمان ارسال</th>
                                    <td>{{ $notification->sentAt ? \Illuminate\Support\Carbon::parse($notification->sentAt)->format('Y-m-d H:i:s') : '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">زمان خواندن</th>
                                    <td>{{ $notification->readAt ? \Illuminate\Support\Carbon::parse($notification->readAt)->format('Y-m-d H:i:s') : '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">زمان شکست</th>
                                    <td>{{ $notification->failedAt ? \Illuminate\Support\Carbon::parse($notification->failedAt)->format('Y-m-d H:i:s') : '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">دلیل خطا</th>
                                    <td>{{ $notification->failureReason ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-light">دادهٔ اضافی</th>
                                    <td>
                                        @if(!empty($notification->data))
                                            <pre class="mb-0 small bg-light p-2 rounded">{{ json_encode($notification->data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
