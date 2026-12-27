@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'گزارش عملکرد جست‌وجوی گوگل')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $reportRoute = $prefix . 'search-console';
        $number = static fn ($value, $decimals = 0) => $value === null ? '—' : number_format((float) $value, $decimals);
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="text-blue mb-1">Google Search Console</h4>
                <p class="text-muted mb-0">عملکرد واقعی جست‌وجوی وب گوگل، بر اساس داده‌های ذخیره‌شده</p>
            </div>
            <div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'index') }}">مانیتورینگ سئو</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'url-inspection', $page ? ['url' => $page] : []) }}">پایش ایندکس{{ $page ? ' صفحه' : '' }}</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'actions', $page ? ['url' => $page] : []) }}">اقدامات پیشنهادی</a>
            </div>
        </div>
        @if($property)
            <p class="text-break" dir="ltr">{{ $property }}</p>
        @endif
        @if($status !== 'ready')
            <div class="alert alert-warning mb-0">
                @switch($status)
                    @case('disabled') اتصال هنوز فعال نشده است. تنظیمات اتصال را روی سرور تکمیل کنید. @break
                    @case('invalid_property') شناسه Property در تنظیمات معتبر نیست. @break
                    @default ابتدا مهاجرت دیتابیس را اجرا کنید. @break
                @endswitch
            </div>
        @else
            <form method="GET" action="{{ route($reportRoute) }}">
                <div class="row align-items-end">
                    <div class="form-group col-md-3">
                        <label for="gsc-range">بازه گزارش</label>
                        <select id="gsc-range" name="range" class="form-control">
                            @foreach([7, 28, 90] as $days)
                                <option value="{{ $days }}" @selected($range === $days)>{{ $days }} روز</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="gsc-page">آدرس دقیق صفحه (اختیاری)</label>
                        <input id="gsc-page" class="form-control" dir="ltr" type="url" name="page" maxlength="8192" value="{{ $page }}" placeholder="https://example.com/page">
                        @error('page') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group col-md-3">
                        <button class="btn btn-primary" type="submit">نمایش گزارش</button>
                        @if($page)
                            <a class="btn btn-outline-secondary" href="{{ route($reportRoute, ['range' => $range]) }}">کل سایت</a>
                        @endif
                    </div>
                </div>
            </form>
            @if($data['last_sync'] === null)
                <p class="alert alert-info mt-3">هنوز داده‌ای ذخیره نشده است. ابتدا اتصال را با فرمان <code>php artisan seo-monitor:gsc:sync --check</code> بررسی و سپس همگام‌سازی اولیه را اجرا کنید.</p>
            @endif
            <div class="small text-muted">
                <span dir="ltr">{{ $data['from'] }} – {{ $data['to'] }}</span>
                | {{ $data['covered_days'] }} از {{ $range }} روز دارای داده سایت
                | آخرین ثبت موفق: <span dir="ltr">{{ $data['last_sync'] ?? '—' }}</span>
            </div>
            @if($data['covered_days'] < $range)
                <p class="alert alert-warning mt-3 mb-0">داده همه روزهای بازه موجود نیست. روزهای فاقد داده صفر محسوب نمی‌شوند؛ گزارش ممکن است ناقص باشد.</p>
            @endif
            @if($data['detail_limited'])
                <p class="alert alert-info mt-3 mb-0">در برخی روزها سقف دریافت ردیف‌های جزئی فعال بوده است؛ گزارش صفحات و عبارات ممکن است ناقص باشد.</p>
            @endif
            @if($page && $data['current']['observed_days'] === 0)
                <p class="alert alert-info mt-3 mb-0">برای این آدرس دقیق ردیفی ثبت نشده است. آدرس canonical گوگل را بررسی کنید؛ نبود داده معادل صفر بازدید یا عدم ایندکس نیست.</p>
            @endif
        @endif
    </div>

    @if($data !== null)
        <div class="row">
            @foreach(['clicks' => ['کلیک', 0], 'impressions' => ['نمایش', 0], 'ctr' => ['CTR (%)', 2], 'position' => ['میانگین جایگاه', 2]] as $metric => [$label, $decimals])
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="card-box pd-20">
                        <div class="text-muted">{{ $label }}</div>
                        <strong class="h4" dir="ltr">{{ $number($data['current'][$metric], $decimals) }}</strong>
                        @if($data['can_compare'])
                            <small class="d-block text-muted">بازه قبل: {{ $number($data['previous'][$metric], $decimals) }}</small>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        @if($page)
            <p class="text-muted small">تعداد روزهای دارای ردیف این صفحه: {{ $data['current']['observed_days'] }} از {{ $range }}. معیارها فقط از ردیف‌های صفحه محاسبه شده‌اند.</p>
        @endif
        @if(!$data['can_compare'])
            <p class="text-muted small">برای مقایسه مطمئن با بازه قبل، داده کافی در هر دو بازه نیاز است.</p>
        @else
            <p class="text-muted small">بازه قبل: <span dir="ltr">{{ $data['previous_from'] }} – {{ $data['previous_to'] }}</span></p>
        @endif

        <div class="card-box pd-20 mb-30">
            <h5 class="mb-3">روند روزانه</h5>
            <details>
                <summary>جدول روزها ({{ $data['daily']->count() }} ردیف)</summary>
                <div class="table-responsive mt-3">
                    <table class="table table-sm">
                        <thead><tr><th>تاریخ</th><th>کلیک</th><th>نمایش</th><th>CTR (%)</th><th>جایگاه</th></tr></thead>
                        <tbody>
                            @forelse($data['daily'] as $row)
                                <tr><td dir="ltr">{{ $row->date }}</td><td>{{ $number($row->clicks) }}</td><td>{{ $number($row->impressions) }}</td><td>{{ $number($row->impressions > 0 ? 100 * $row->clicks / $row->impressions : null, 2) }}</td><td>{{ $number($row->impressions > 0 ? $row->position : null, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="5">داده‌ای ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
        </div>

        @if(!$page)
            @foreach(['pages' => ['صفحات پربازدید', '۲۰ صفحه بر اساس کلیک ثبت‌شده'], 'opportunities' => ['فرصت‌های بهبود', 'صفحات با حداقل ۱۰۰ نمایش، جایگاه ۴ تا ۲۰ و CTR کمتر از ۳٪ (معیار پیشنهادی)']] as $group => [$title, $description])
                <div class="card-box pd-20 mb-30">
                    <h5>{{ $title }}</h5>
                    <p class="small text-muted">{{ $description }}</p>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>صفحه</th><th>کلیک</th><th>نمایش</th><th>CTR (%)</th><th>جایگاه</th></tr></thead>
                            <tbody>
                                @forelse($data[$group] as $row)
                                    <tr>
                                        <td class="text-break" dir="ltr"><a href="{{ route($reportRoute, ['range' => $range, 'page' => $row->page_url]) }}">{{ $row->page_url }}</a></td>
                                        <td>{{ $number($row->clicks) }}</td><td>{{ $number($row->impressions) }}</td><td>{{ $number($row->ctr, 2) }}</td><td>{{ $number($row->position, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5">ردیف قابل نمایش وجود ندارد.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
            <div class="card-box pd-20 mb-30">
                <h5>افت عملکرد محتوا</h5>
                <p class="small text-muted">افت حداقل ۲۰٪ کلیک در ۱۰۰ صفحه برتر بازه قبل (حداقل ۱۰ کلیک)، فقط برای صفحاتی که در هر دو بازه ردیف دارند. این نشانه نیاز به بررسی است، نه تشخیص علت افت.</p>
                @if(!$data['can_report_decay'])
                    <p class="alert alert-info mb-0">پوشش یا دریافت جزئیات دو بازه برای مقایسه کافی نیست.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>صفحه</th><th>کلیک قبلی</th><th>کلیک فعلی</th><th>افت (%)</th></tr></thead>
                            <tbody>
                                @forelse($data['decay'] as $row)
                                    <tr><td class="text-break" dir="ltr"><a href="{{ route($reportRoute, ['range' => $range, 'page' => $row->page_url]) }}">{{ $row->page_url }}</a></td><td>{{ $number($row->previous_clicks) }}</td><td>{{ $number($row->clicks) }}</td><td>{{ $number($row->drop, 1) }}</td></tr>
                                @empty
                                    <tr><td colspan="4">موردی در نمونه قابل مقایسه پیدا نشد.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="card-box pd-20 mb-30">
                <h5>هم‌پوشانی کلمات کلیدی</h5>
                <p class="small text-muted">عبارات دارای حداقل دو صفحه و مجموع ۱۰۰ نمایش در ردیف‌های صفحه–عبارت. این فقط سیگنال بررسی رقابت داخلی است؛ نمایش چند صفحه لزوماً مشکل نیست.</p>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>عبارت جست‌وجو</th><th>تعداد صفحات</th><th>نمایش ثبت‌شده</th></tr></thead>
                        <tbody>
                            @forelse($data['overlap'] as $row)
                                <tr><td dir="auto"><a href="{{ route($reportRoute, ['range' => $range, 'keyword' => $row->query_text]) }}#keyword-pages">{{ $row->query_text }}</a></td><td>{{ $number($row->page_count) }}</td><td>{{ $number($row->impressions) }}</td></tr>
                            @empty
                                <tr><td colspan="3">موردی در داده‌های موجود پیدا نشد.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($data['keyword'] !== null)
            <div class="card-box pd-20 mb-30" id="keyword-pages">
                <h5 class="mb-2">صفحات مرتبط با عبارت: <span dir="auto">{{ $data['keyword'] }}</span></h5>
                <p class="small text-muted">حداکثر ۲۰ صفحه بر اساس نمایش ثبت‌شده برای این عبارت</p>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>صفحه</th><th>کلیک</th><th>نمایش</th><th>جایگاه</th></tr></thead>
                        <tbody>
                            @forelse($data['keyword_pages'] as $row)
                                <tr><td class="text-break" dir="ltr"><a href="{{ route($reportRoute, ['range' => $range, 'page' => $row->page_url]) }}">{{ $row->page_url }}</a></td><td>{{ $number($row->clicks) }}</td><td>{{ $number($row->impressions) }}</td><td>{{ $number($row->position, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="4">صفحه‌ای در داده‌های موجود ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card-box pd-20 mb-30">
            <h5 class="mb-3">عبارات جست‌وجوی پرتکرار بر اساس کلیک</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>عبارت</th><th>کلیک</th><th>نمایش</th><th>CTR (%)</th><th>جایگاه</th></tr></thead>
                    <tbody>
                        @forelse($data['queries'] as $row)
                            <tr><td dir="auto">{{ $row->query_text }}</td><td>{{ $number($row->clicks) }}</td><td>{{ $number($row->impressions) }}</td><td>{{ $number($row->ctr, 2) }}</td><td>{{ $number($row->position, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="5">داده‌ای ثبت نشده است.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted">گوگل برخی عبارات را برای حفظ حریم خصوصی پنهان می‌کند و جزئیات محدود به ردیف‌های قابل دریافت است. آمار کل سایت جداگانه دریافت می‌شود و الزاماً با مجموع ردیف‌ها برابر نیست. تاریخ‌ها بر اساس منطقه زمانی Pacific و فقط داده نهایی هستند.</small>
        </div>
    @endif
@endsection
