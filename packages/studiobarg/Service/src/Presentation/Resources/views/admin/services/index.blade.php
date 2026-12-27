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
                        <li class="breadcrumb-item active" aria-current="page">
                            سرویس‌ها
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
                <h4 class="text-blue h4">مدیریت سرویس‌ها</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.services.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> افزودن سرویس جدید
                </a>
                <a href="{{ route('admin.services.trash') }}" class="btn btn-warning">
                    <i class="fa fa-trash"></i> سطل زباله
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

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.services.index') }}" class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <input type="text" name="q" class="form-control" placeholder="جستجو در عنوان یا سئو..." value="{{ request('q') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <select name="category_id" class="form-control">
                                <option value="">همه دسته‌ها</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <select name="status" class="form-control">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="1" @selected(request('status')==='1')>منتشر</option>
                                <option value="0" @selected(request('status')==='0')>پیش‌نویس</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> جستجو
                            </button>
                            <a href="{{ route('admin.services.index') }}" class="btn btn-secondary">
                                <i class="fa fa-refresh"></i> پاک کردن
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>تصویر</th>
                        <th>عنوان</th>
                        <th>دسته</th>
                        <th>وضعیت</th>
                        <th>قیمت</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $item)
                        <tr>
                            <td>
                                @php($f = $item->getFirstMedia('featured_image'))
                                @if($f)
                                    <img src="{{ $f->getUrl('thumb') }}" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;" alt="تصویر شاخص">
                                @else
                                    <div class="bg-light d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                        <i class="fa fa-image text-muted"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $item->title }}</strong>
                                <br>
                                <small class="text-muted">{{ $item->slug }}</small>
                            </td>
                            <td>{{ $item->category?->title ?? '-' }}</td>
                            <td>
                                @if($item->status)
                                    <span class="badge badge-success">منتشر</span>
                                @else
                                    <span class="badge badge-secondary">پیش‌نویس</span>
                                @endif
                            </td>
                            <td>{{ number_format($item->price,2) }}</td>
                            <td>{{ optional($item->created_at)->format('Y/m/d') }}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.services.show', $item) }}" class="btn btn-outline-primary" title="مشاهده">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.services.edit', $item) }}" class="btn btn-outline-warning" title="ویرایش">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <a href="{{ route('admin.services.media.index', $item) }}" class="btn btn-outline-info" title="مدیریت رسانه">
                                        <i class="fa fa-images"></i>
                                    </a>
                                    <form action="{{ route('admin.services.destroy', $item) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" onclick="return confirm('آیا مطمئن هستید که می‌خواهید این سرویس را حذف کنید؟')" title="حذف">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                <div class="alert alert-info">
                                    <i class="fa fa-info-circle fa-2x mb-3"></i>
                                    <h5>سرویسی یافت نشد</h5>
                                    <p>هنوز سرویسی ایجاد نشده است.</p>
                                    <a href="{{ route('admin.services.create') }}" class="btn btn-primary">
                                        <i class="fa fa-plus"></i> افزودن اولین سرویس
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($services->hasPages())
            <div class="d-flex justify-content-center">
                {{ $services->links() }}
            </div>
        @endif
    </div>
@endsection
