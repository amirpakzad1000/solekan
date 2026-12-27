@extends(config('notification.admin_layout') ?: 'notification::admin.layouts.app')

@section('title', 'ویرایش قالب اعلان')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">ویرایش قالب: {{ $template->getCode() }}</h4>
                    <a href="{{ route('admin.notifications.templates.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-right"></i> بازگشت به لیست
                    </a>
                </div>
                <div class="card-body">
                    @include('Notification::admin.templates._form', [
                        'template' => $template,
                        'channels' => $channels,
                        'action' => route('admin.notifications.templates.update', $template->getId()),
                        'method' => 'PUT',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
