@extends(config('service.presentation.admin_layout', 'service::layouts.standalone'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ (Route::has(config('service.presentation.dashboard_route', 'admin.dashboard')) ? route(config('service.presentation.dashboard_route', 'admin.dashboard')) : url('/')) }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.services.index') }}">سرویس‌ها</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            سطل زباله
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">سرویس‌های حذف‌شده</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.services.index') }}" class="btn btn-primary">
                    <i class="fa fa-arrow-right"></i>
                    بازگشت به لیست
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                <tr>
                    <th>#</th>
                    <th>عنوان</th>
                    <th>دسته‌بندی</th>
                    <th>قیمت</th>
                    <th>وضعیت</th>
                    <th>تاریخ حذف</th>
                    <th>عملیات</th>
                </tr>
                </thead>
                <tbody>
                @forelse($services as $service)
                    <tr>
                        <td>{{ $service->id }}</td>
                        <td>
                            <strong>{{ $service->title }}</strong>
                            @if($service->short_description)
                                <br><small class="text-muted">{{ Str::limit($service->short_description, 50) }}</small>
                            @endif
                        </td>
                        <td>
                            @if($service->category)
                                <span class="badge badge-info">{{ $service->category->title }}</span>
                            @else
                                <span class="text-muted">بدون دسته‌بندی</span>
                            @endif
                        </td>
                        <td>
                            @if($service->price)
                                {{ number_format($service->price) }} تومان
                            @else
                                <span class="text-muted">قیمت نامشخص</span>
                            @endif
                        </td>
                        <td>
                            @if($service->status)
                                <span class="badge badge-success">فعال</span>
                            @else
                                <span class="badge badge-secondary">غیرفعال</span>
                            @endif
                        </td>
                        <td>
                            <small>{{ $service->deleted_at->format('Y/m/d H:i') }}</small>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <!-- Restore Button -->
                                <form action="{{ route('admin.services.restore', $service->id) }}" method="POST"
                                      class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm"
                                            onclick="return confirm('آیا مطمئن هستید که می‌خواهید این سرویس را بازگردانی کنید؟')">
                                        <i class="fa fa-undo"></i>
                                        بازگردانی
                                    </button>
                                </form>

                                <!-- Force Delete Button -->
                                <button type="button" class="btn btn-danger btn-sm"
                                        onclick="confirmForceDelete('{{ $service->id }}')">
                                    <i class="fa fa-trash"></i>
                                    حذف کامل
                                </button>
                            </div>

                            <!-- Force Delete Form (Hidden) -->
                            <form id="force-delete-form-{{ $service->id }}"
                                  action="{{ route('admin.services.force-delete', $service->id) }}"
                                  method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="confirmation" value="DELETE">
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">
                            <div class="py-4">
                                <i class="fa fa-trash fa-3x text-muted mb-3"></i>
                                <p class="text-muted">هیچ سرویس حذف‌شده‌ای یافت نشد.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($services->hasPages())
            <div class="d-flex justify-content-center">
                {{ $services->links() }}
            </div>
        @endif
    </div>
    @push('js')
        <script>
            function confirmForceDelete(serviceId) {
                const confirmation = prompt('برای حذف کامل این سرویس، کلمه DELETE را تایپ کنید:');

                if (confirmation === 'DELETE') {
                    document.getElementById('force-delete-form-' + serviceId).submit();
                } else if (confirmation !== null) {
                    alert('کلمه تایید اشتباه است. عملیات لغو شد.');
                }
            }
        </script>
    @endpush
@endsection
