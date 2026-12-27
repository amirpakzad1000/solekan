@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'تاریخچه و پایش تغییرات سئو')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'crawl-history';
        $kinds = [
            'new' => ['نیازمند بازبینی جدید', 'danger'],
            'resolved' => ['رفع مشاهده‌شده', 'success'],
            'persistent' => ['همچنان مشاهده‌شده', 'warning'],
            'changed' => ['تغییر مشاهده‌شده', 'info'],
            'unconfirmed' => ['شواهد ناکافی', 'secondary'],
        ];
        $fields = ['http' => 'HTTP', 'redirect' => 'تغییرمسیر', 'canonical' => 'Canonical', 'noindex' => 'Index / Noindex', 'nofollow' => 'Follow / Nofollow', 'title' => 'عنوان صفحه'];
        $stops = ['queue_exhausted' => 'پایان صف محدود', 'request_limit' => 'سقف درخواست', 'time_limit' => 'سقف زمان', 'server_backoff' => 'کاهش فشار سرور'];
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h4 class="text-blue mb-1">تاریخچه و پایش تغییرات سئو</h4>
            <div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'technical-crawl') }}">گزارش خزنده</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'actions') }}">مرکز اقدامات</a>
            </div>
        </div>
        @if($state === 'disabled')
            <p class="alert alert-info mb-0">خزنده یا ذخیره تاریخچه غیرفعال است. تنظیمات SEO_MONITOR_CRAWLER_ENABLED و SEO_MONITOR_CRAWLER_HISTORY_ENABLED را بررسی کنید.</p>
        @elseif($state === 'migration_required')
            <p class="alert alert-info mb-0">ابتدا Migration تاریخچه خزنده را اجرا کنید.</p>
        @elseif($current === null)
            <p class="mb-1">هنوز Snapshot ثبت نشده است. خزنده را در ترمینال اجرا کنید.</p>
            <pre dir="ltr" class="small mb-0">php artisan seo-monitor:crawl</pre>
        @else
            <p class="small text-muted">تاریخچه پاسخ واقعی HTTP و HTML سرور؛ برای مقایسه دو نمونه ثبت‌شده، گزارش قدیمی‌تر و گزارش جدیدتر را انتخاب کنید. تغییر یک فیلد الزاماً به معنای افت رتبه گوگل نیست.</p>
            @if(count($snapshots) >= 2)
                <form method="GET" action="{{ route($route) }}" class="row align-items-end">
                    @foreach(['baseline' => ['گزارش مبنا (قدیمی‌تر)', $baseline], 'current' => ['گزارش مقصد (جدیدتر)', $current]] as $name => [$label, $selected])
                        <div class="form-group col-lg-4 col-md-6">
                            <label for="history-{{ $name }}">{{ $label }}</label>
                            <select class="form-control" id="history-{{ $name }}" name="{{ $name }}" required>
                                @foreach($snapshots as $snapshot)
                                    <option value="{{ $snapshot['id'] }}" @selected((int) ($selected['id'] ?? 0) === (int) $snapshot['id'])>
                                        #{{ $snapshot['id'] }} — {{ $snapshot['scanned_at'] }} ({{ $snapshot['complete_count'] }}/{{ $snapshot['observed_count'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div class="form-group col-lg-4"><button class="btn btn-primary">مقایسه گزارش‌ها</button></div>
                </form>
            @endif
            @if($selectionError !== null)
                <p class="alert alert-warning mb-0">{{ $selectionError }}</p>
            @elseif($comparison === null)
                <p class="alert alert-info mb-0">این گزارش هنوز مبنای مقایسه قدیمی‌تر ندارد. پس از اجرای مجدد خزنده، مقایسه در دسترس خواهد بود.</p>
            @else
                <div class="row mb-2">
                    @foreach(['مبنا' => $baseline, 'مقصد' => $current] as $label => $snapshot)
                        <div class="col-md-6 mb-2">
                            <div class="border rounded p-3">
                                <strong>{{ $label }} — #{{ $snapshot['id'] }}</strong>
                                <span class="d-block text-muted small" dir="ltr">{{ $snapshot['scanned_at'] }}</span>
                                <span class="small">{{ $snapshot['complete_count'] }} پاسخ کامل از {{ $snapshot['observed_count'] }} URL تلاش‌شده؛ {{ $snapshot['html_count'] }} HTML تحلیل‌شده</span>
                                <span class="d-block small text-muted">{{ $stops[$snapshot['stop_reason']] ?? $snapshot['stop_reason'] }} | robots.txt: {{ $snapshot['robots_status'] ?? 'نامشخص' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="small text-muted mb-1">پوشش مشترک: {{ $comparison['coverage']['common'] }} URL، {{ $comparison['coverage']['common_complete'] }} پاسخ کامل مشترک و {{ $comparison['coverage']['common_html'] }} HTML مشترک. فقط در مبنا: {{ $comparison['coverage']['only_before'] }}؛ فقط در مقصد: {{ $comparison['coverage']['only_after'] }}.</p>
                <p class="small text-muted mb-0">صفحه‌ای که بررسی نشده، پاسخ ناقص دارد یا شرایط ارزیابی آن تغییر کرده است، بدون شواهد کافی رفع‌شده یا خراب اعلام نمی‌شود. گزارش‌ها نمونه محدود هستند و JavaScript اجرا نمی‌شود.</p>
            @endif
        @endif
    </div>

    @if($comparison !== null)
        @if($comparison['counts']['new'] > 0)
            <div class="alert alert-warning">در این مقایسه {{ $comparison['counts']['new'] }} مورد نیازمند بازبینی جدید مشاهده شده است. این تعداد مربوط به فیلدهای بررسی‌شده است، نه تعداد صفحات یا افت رتبه.</div>
        @endif
        <div class="row">
            @foreach($kinds as $key => [$label, $color])
                <div class="col-lg col-md-4 col-6 mb-20">
                    <a class="card-box pd-20 d-block {{ $kind === $key ? 'border border-primary' : '' }}" href="{{ route($route, ['baseline' => $baseline['id'], 'current' => $current['id'], 'kind' => $key, 'field' => $field, 'q' => $query]) }}">
                        <small class="d-block text-muted">{{ $label }}</small>
                        <span class="h4 text-{{ $color }}">{{ $comparison['counts'][$key] }}</span>
                    </a>
                </div>
            @endforeach
        </div>
        <div class="card-box pd-20 mb-30">
            <form method="GET" action="{{ route($route) }}" class="row align-items-end mb-3">
                <input type="hidden" name="baseline" value="{{ $baseline['id'] }}">
                <input type="hidden" name="current" value="{{ $current['id'] }}">
                <div class="form-group col-lg-3 col-md-6">
                    <label for="history-kind">نوع نتیجه</label>
                    <select class="form-control" id="history-kind" name="kind">
                        <option value="">همه</option>
                        @foreach($kinds as $key => [$label, $color])
                            <option value="{{ $key }}" @selected($kind === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="history-field">فیلد</label>
                    <select class="form-control" id="history-field" name="field">
                        <option value="">همه</option>
                        @foreach($fields as $key => $label)
                            <option value="{{ $key }}" @selected($field === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-lg-4 col-md-8">
                    <label for="history-query">جستجوی URL</label>
                    <input class="form-control" id="history-query" name="q" value="{{ $query }}" maxlength="200" dir="auto">
                </div>
                <div class="form-group col-lg-2 col-md-4"><button class="btn btn-primary">فیلتر</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>وضعیت</th><th>URL / فیلد</th><th>مبنا</th><th>مقصد</th></tr></thead>
                    <tbody>
                        @forelse($events as $event)
                            <tr>
                                <td><span class="badge badge-{{ $kinds[$event['kind']][1] }}">{{ $kinds[$event['kind']][0] }}</span></td>
                                <td class="text-break">
                                    <a dir="ltr" href="{{ route($prefix . 'technical-crawl', ['tab' => 'responses', 'q' => mb_substr($event['url'], 0, 200)]) }}">{{ rawurldecode($event['url']) }}</a>
                                    <small class="d-block text-muted">{{ $fields[$event['field']] }}</small>
                                    @if($event['value_changed'] && $event['before'] === $event['after'])
                                        <small class="d-block text-muted">تغییر در جزئیات فراتر از پیش‌نمایش</small>
                                    @endif
                                </td>
                                @foreach(['before', 'after'] as $side)
                                    <td class="text-break">
                                        @if(!$event[$side . '_known'])
                                            <span class="text-muted">مشاهده معتبر ندارد</span>
                                        @else
                                            <span dir="auto">{{ $event[$side] === '' ? 'خالی' : $event[$side] }}</span>
                                            @if($event[$side . '_assessment'] === true)
                                                <small class="d-block text-warning">نیازمند بازبینی</small>
                                            @elseif($event[$side . '_assessment'] === null && $event['kind'] === 'unconfirmed')
                                                <small class="d-block text-muted">قابل ارزیابی نیست</small>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">در پوشش و فیلتر فعلی موردی برای نمایش نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $events->links('pagination::bootstrap-4') }}
            <p class="small text-muted mb-0">رفع مشاهده‌شده تنها بر اساس همان فیلد و دو گزارش انتخابی است. وضعیت گردش کار مرکز اقدامات خودکار تغییر نمی‌کند.</p>
        </div>
    @endif
@endsection
