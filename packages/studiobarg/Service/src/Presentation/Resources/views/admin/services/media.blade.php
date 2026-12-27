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
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.services.show', $service) }}">{{ $service->title }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            مدیریت رسانه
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
                <h4 class="text-blue h4">مدیریت رسانه - {{ $service->title }}</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.services.show', $service) }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> بازگشت به سرویس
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

        <!-- Upload Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>افزودن رسانه جدید</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.services.media.store', $service) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>انتخاب فایل</label>
                                <input type="file" name="file" class="form-control" required accept="image/*,video/mp4,application/pdf">
                                <small class="form-text text-muted">فرمت‌های مجاز: تصاویر، ویدیو و PDF</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>دسته‌بندی</label>
                                <select name="collection" class="form-control">
                                    <option value="gallery">گالری</option>
                                    <option value="featured_image">تصویر شاخص</option>
                                    <option value="documents">اسناد</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa fa-upload"></i> آپلود
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Media Grid -->
        <div class="card">
            <div class="card-header">
                <h5>رسانه‌های موجود ({{ $media->count() }} فایل)</h5>
            </div>
            <div class="card-body">
                @if($media->count() > 0)
                    <div class="row">
                        @foreach($media as $item)
                            <div class="col-md-3 mb-3">
                                <div class="media-preview">
                                    @if(str_starts_with($item->mime_type, 'image/'))
                                        <img src="{{ $item->getUrl('thumb') }}" alt="{{ $item->name }}" class="img-fluid rounded">
                                    @elseif(str_starts_with($item->mime_type, 'video/'))
                                        <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 150px;">
                                            <i class="fa fa-video text-muted fa-3x"></i>
                                        </div>
                                    @else
                                        <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 150px;">
                                            <i class="fa fa-file text-muted fa-3x"></i>
                                        </div>
                                    @endif
                                    
                                    <div class="mt-2">
                                        <small class="text-muted d-block">{{ $item->name }}</small>
                                        <small class="text-muted d-block">{{ $item->collection_name }}</small>
                                        <small class="text-muted d-block">{{ number_format($item->size / 1024, 1) }} KB</small>
                                    </div>
                                    
                                    <form method="post" action="{{ route('admin.services.media.destroy', [$service, $item->id]) }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm mt-2 w-100" onclick="return confirm('آیا مطمئن هستید؟')">
                                            <i class="fa fa-trash"></i> حذف
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fa fa-images fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">هنوز رسانه‌ای آپلود نشده است</h5>
                        <p class="text-muted">فایل‌های خود را از طریق فرم بالا آپلود کنید</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('styles')
<link href="{{ asset('front/custom.css') }}" rel="stylesheet">
@endpush