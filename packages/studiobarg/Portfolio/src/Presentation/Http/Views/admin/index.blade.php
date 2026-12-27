@extends(config('portfolio.presentation.admin_layout', 'portfolio::layouts.standalone'))

@section('title', 'نمونه‌کارها')

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ (Route::has(config('portfolio.presentation.dashboard_route', 'admin.dashboard')) ? route(config('portfolio.presentation.dashboard_route', 'admin.dashboard')) : url('/')) }}">پیشخوان</a></li>
                        <li class="breadcrumb-item active" aria-current="page">نمونه‌کارها</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle"></i>
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">نمونه‌کارها</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.portfolios.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> ایجاد نمونه‌کار جدید
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.portfolios.index') }}" class="mb-3">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control" placeholder="جستجو در عنوان..." value="{{ request('q') }}">
                </div>
                <div class="col-md-3">
                    <select name="service_id" class="form-control">
                        <option value="">همه خدمات</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" {{ request('service_id') == $service->id ? 'selected' : '' }}>
                                {{ $service->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">جستجو</button>
                    @if(request('q') || request('service_id'))
                        <a href="{{ route('admin.portfolios.index') }}" class="btn btn-secondary">پاک‌سازی</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>اسلاگ</th>
                        <th>وضعیت</th>
                        <th>مشتری</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($portfolios as $portfolio)
                        @php
                            $locale = app()->getLocale();
                            $trans  = null;
                            if ($portfolio->relationLoaded('translations')) {
                                $trans = $portfolio->translations->firstWhere('locale', $locale)
                                         ?? $portfolio->translations->first();
                            }
                            $title = $trans?->title ?? $portfolio->title ?? '—';
                            $slug  = $portfolio->getSlugForLocale($locale) ?? '—';
                        @endphp
                        <tr>
                            <td>
                                {{ $title }}
                                @if($portfolio->translations->count() > 1)
                                    @foreach($portfolio->translations as $t)
                                        @if($t->locale !== $locale)
                                            <span class="badge badge-light text-muted" style="font-size:10px;">{{ strtoupper($t->locale) }}: {{ Str::limit($t->title, 20) }}</span>
                                        @endif
                                    @endforeach
                                @endif
                            </td>
                            <td><code>{{ $slug }}</code></td>
                            <td>
                                @if($portfolio->status)
                                    <span class="badge badge-success">فعال</span>
                                @else
                                    <span class="badge badge-secondary">غیرفعال</span>
                                @endif
                            </td>
                            <td>{{ $portfolio->client_name ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($portfolio->created_at)->format('Y/m/d') }}</td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.portfolios.edit', $portfolio->id) }}" class="btn btn-sm btn-warning" title="ویرایش">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.portfolios.toggle-status', $portfolio->id) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-info" title="تغییر وضعیت">
                                            <i class="fa fa-toggle-{{ $portfolio->status ? 'on' : 'off' }}"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.portfolios.destroy', $portfolio->id) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="حذف"
                                                onclick="return confirm('آیا مطمئن هستید که می‌خواهید این نمونه‌کار را حذف کنید؟')">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">هیچ نمونه‌کاری یافت نشد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $portfolios->appends(request()->query())->links() }}
        </div>
    </div>
@endsection
