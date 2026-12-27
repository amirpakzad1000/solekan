@extends(config('notification.admin_layout') ?: 'notification::admin.layouts.app')

@section('title', 'مدیریت قالب‌های اعلان')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">لیست قالب‌های اعلان</h4>
                    <a href="{{ route('admin.notifications.templates.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> ایجاد قالب جدید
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

                    @if(count($templates) > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>کد</th>
                                        <th>کانال</th>
                                        <th>وضعیت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($templates as $template)
                                        <tr>
                                            <td><code>{{ $template->getCode() }}</code></td>
                                            <td>
                                                <span class="badge bg-secondary text-uppercase">
                                                    {{ $template->getChannel()->getValue() }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($template->isActive())
                                                    <span class="badge bg-success">فعال</span>
                                                @else
                                                    <span class="badge bg-secondary">غیرفعال</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.notifications.templates.edit', $template->getId()) }}"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> ویرایش
                                                </a>
                                                <form action="{{ route('admin.notifications.templates.destroy', $template->getId()) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('آیا از حذف این قالب اطمینان دارید؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i> حذف
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> هیچ قالبی یافت نشد.
                            <a href="{{ route('admin.notifications.templates.create') }}" class="alert-link">ایجاد قالب جدید</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
