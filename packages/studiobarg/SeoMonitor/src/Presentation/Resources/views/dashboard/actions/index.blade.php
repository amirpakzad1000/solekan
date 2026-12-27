@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'مرکز اقدامات سئو')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'actions';
        $statuses = trans('seo-monitor::actions.statuses', [], 'fa');
        $kinds = trans('seo-monitor::actions.kinds', [], 'fa');
        $warnings = trans('seo-monitor::actions.warnings', [], 'fa');
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="text-blue mb-1">مرکز اقدامات سئو</h4>
                <p class="text-muted mb-0">اولویت‌بندی و پیگیری پیشنهادها بر اساس شواهد ذخیره‌شده</p>
            </div>
            <div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'index') }}">مانیتورینگ سئو</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'internal-links') }}">لینک‌سازی داخلی</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'technical-crawl') }}">خزنده فنی</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'crawl-history') }}">تاریخچه سئو</a>
                @if($state === 'ready')
                    <form class="d-inline" method="POST" action="{{ route($route . '.refresh') }}">
                        @csrf
                        <button class="btn btn-primary btn-sm">بروزرسانی پیشنهادها</button>
                    </form>
                @endif
            </div>
        </div>
        @if(session('action_error'))
            <p class="alert alert-warning">{{ session('action_error') }}</p>
        @endif
        @if(session('action_refresh'))
            @php($refresh = session('action_refresh'))
            <div class="alert alert-success">{{ $refresh['detected'] }} پیشنهاد مشاهده شد؛ {{ $refresh['created'] }} اقدام جدید ثبت شد.</div>
            @foreach($refresh['warnings'] as $warning)
                <div class="alert alert-warning py-2">{{ $warnings[$warning] ?? $warning }}</div>
            @endforeach
        @endif
        @if($state !== 'ready')
            <p class="alert alert-info mb-0">{{ $state === 'disabled' ? 'مرکز اقدامات غیرفعال است.' : 'ابتدا Migration مرکز اقدامات را اجرا کنید.' }}</p>
        @else
            <p class="small text-muted mb-0">بروزرسانی فقط داده‌های ذخیره‌شده را می‌خواند، هیچ درخواست گوگل یا تغییر خودکار محتوا ندارد و وضعیت انتخابی مدیران را تغییر نمی‌دهد. نبود داده معادل نبود مشکل نیست؛ فهرست، نمونه‌ای از پیشنهادهای قابل بررسی است.</p>
        @endif
    </div>

    @if($data !== null)
        <div class="row">
            @foreach($statuses as $key => $label)
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="card-box pd-20">
                        <small class="d-block text-muted">{{ $label }}</small>
                        <a class="h4" href="{{ route($route, ['status' => $key]) }}">{{ $data['counts'][$key] }}</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card-box pd-20 mb-30">
            <form method="GET" action="{{ route($route) }}" class="mb-3">
                <div class="row align-items-end">
                    <div class="form-group col-md-3">
                        <label for="action-status">وضعیت</label>
                        <select id="action-status" name="status" class="form-control">
                            @foreach(['active' => 'فعال', 'all' => 'همه'] + $statuses as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="action-scope">منبع</label>
                        <select id="action-scope" name="scope" class="form-control">
                            <option value="">همه</option>
                            <option value="local" @selected($scope === 'local')>داخلی</option>
                            <option value="gsc" @selected($scope === 'gsc')>گوگل</option>
                        </select>
                    </div>
                    <div class="form-group col-md-5">
                        <label for="action-url">URL دقیق (اختیاری)</label>
                        <input id="action-url" name="url" type="url" dir="ltr" class="form-control" value="{{ $url }}" maxlength="8192">
                    </div>
                    <div class="form-group col-md-2"><button class="btn btn-primary btn-block">فیلتر</button></div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>اقدام پیشنهادی</th><th>اولویت</th><th>منبع</th><th>وضعیت</th><th>آخرین مشاهده</th><th>جزئیات</th></tr></thead>
                    <tbody>
                        @forelse($data['rows'] as $item)
                            <tr>
                                <td class="text-break"><strong>{{ $kinds[$item->kind][0] ?? $item->kind }}</strong><small class="d-block" dir="auto">{{ $item->label }}</small></td>
                                <td><span class="badge badge-{{ $item->priority >= 80 ? 'danger' : ($item->priority >= 60 ? 'warning' : 'secondary') }}">{{ $item->priority >= 80 ? 'بالا' : ($item->priority >= 60 ? 'متوسط' : 'عادی') }} ({{ $item->priority }})</span></td>
                                <td>{{ $item->scope === 'gsc' ? 'گوگل' : 'داخلی' }}</td>
                                <td>{{ $statuses[$item->status] ?? $item->status }}</td>
                                <td dir="ltr">{{ $item->last_detected_at }}</td>
                                <td><a class="btn btn-sm btn-outline-primary" href="{{ route($route . '.show', $item->id) }}">بررسی</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6">اقدامی مطابق این فیلتر ثبت نشده است. ابتدا پیشنهادها را بروزرسانی کنید.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data['rows']->links('pagination::bootstrap-4') }}
            <small class="text-muted">اولویت‌ها معیار داخلی برای صف انجام کار هستند، نه امتیاز رتبه‌بندی گوگل. آخرین مشاهده زمان تولید پیشنهاد از داده‌های موجود است.</small>
        </div>
    @endif
@endsection
