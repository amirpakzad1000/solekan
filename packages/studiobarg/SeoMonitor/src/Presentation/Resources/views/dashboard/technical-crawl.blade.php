@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'خزنده فنی سئو')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'technical-crawl';
        $tabs = ['issues' => 'اقدامات پیشنهادی', 'responses' => 'پاسخ صفحات', 'redirects' => 'تغییرمسیرها', 'isolated' => 'بدون ورودی مشاهده‌شده'];
        $stops = ['queue_exhausted' => 'پایان صف محدود', 'request_limit' => 'رسیدن به سقف درخواست', 'time_limit' => 'رسیدن به سقف زمان', 'server_backoff' => 'توقف برای کاهش فشار سرور'];
        $warnings = [
            'entry_route_unavailable' => 'بعضی مسیرهای ورودی در دسترس نبودند.',
            'inventory_missing_or_stale' => 'گزارش لینک‌سازی فاز سیزدهم موجود یا تازه نیست؛ تطبیق ایندکس و بررسی صفحات بدون ورودی محدود است.',
            'inventory_unavailable' => 'خواندن فهرست مقصدهای مورد انتظار ممکن نبود.',
            'frontier_limited' => 'صف URLهای کشف‌شده به سقف نمونه رسید.',
            'html_links_limited' => 'لینک‌های بعضی صفحات به دلیل تعداد زیاد یا Base URL نامعتبر کامل بررسی نشدند.',
            'incomplete_page_observation' => 'بعضی پاسخ‌ها یا تحلیل HTML کامل نبودند.',
        ];
        $canonical = ['self' => 'همان URL', 'missing' => 'مشاهده نشد', 'different' => 'URL متفاوت', 'ambiguous' => 'چند مقصد یا متناقض', 'outside_or_invalid' => 'خارج محدوده یا نامعتبر'];
        $redirect = ['single' => 'یک تغییرمسیر', 'chain' => 'زنجیره مشاهده‌شده', 'loop' => 'حلقه مشاهده‌شده', 'hop_limit' => 'سقف دنبال‌کردن تغییرمسیر', 'unchecked' => 'مقصد بررسی نشد', 'outside_scope' => 'خارج محدوده مجاز', 'missing_or_multiple_location' => 'Location نامشخص', 'destination_error' => 'پاسخ خطای مقصد', 'destination_restricted' => 'دسترسی محدود مقصد', 'destination_rate_limited' => 'محدودیت درخواست مقصد', 'destination_other_status' => 'پاسخ دیگر مقصد'];
        $errors = ['timeout' => 'اتمام زمان درخواست', 'body_limit' => 'سقف اندازه بدنه', 'header_limit' => 'سقف اندازه هدر', 'transport_error' => 'خطای اتصال یا TLS'];
        $kinds = trans('seo-monitor::actions.kinds', [], 'fa');
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h4 class="text-blue mb-1">خزنده فنی سئو</h4>
            <div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'internal-links') }}">لینک‌سازی داخلی</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'actions') }}">مرکز اقدامات</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'crawl-history') }}">تاریخچه و مقایسه</a>
            </div>
        </div>
        @if($state === 'disabled')
            <p class="alert alert-info mb-2">خزنده به‌صورت پیش‌فرض غیرفعال است. برای اجرای کنترل‌شده، تنظیمات را در محیط پروژه فعال کنید.</p>
            <pre dir="ltr" class="small mb-0">SEO_MONITOR_CRAWLER_ENABLED=true
SEO_MONITOR_CRAWLER_ALLOW_LOOPBACK=true</pre>
            <small class="text-muted">گزینه دوم فقط برای محیط local و localhost (IPv4 127.0.0.1) است.</small>
        @elseif($state === 'migration_required')
            <p class="alert alert-info mb-0">ابتدا Migration گزارش خزنده را اجرا کنید.</p>
        @else
            <p class="small text-muted mb-2">برای جلوگیری از timeout درخواست وب، خزنده از ترمینال یا Scheduler اجرا می‌شود. هیچ درخواست خارجی، فرم یا URL دارای Query دنبال نمی‌شود.</p>
            <pre dir="ltr" class="small mb-2">php artisan seo-monitor:crawl</pre>
            @if($report === null)
                <p class="text-muted mb-0">هنوز گزارش پاسخ واقعی صفحات ثبت نشده است.</p>
            @else
                <p class="small text-muted mb-1">زمان گزارش: <span dir="ltr">{{ $report['scanned_at'] }}</span> | دلیل توقف: {{ $stops[$report['stop_reason']] ?? $report['stop_reason'] }}</p>
                <p class="small text-muted mb-1">پوشش: {{ $report['requests'] }} از {{ $report['request_limit'] }} درخواست؛ {{ $report['expected_checked'] }} از {{ $report['expected_count'] }} مقصد فهرست فاز ۱۳ تلاش شده‌اند؛ {{ $report['roots_analyzed'] }} صفحه ورودی تحلیل شده است.</p>
                <p class="small text-muted">robots.txt: <span dir="ltr">{{ $report['robots_status'] ?? '—' }}</span>
                    @if($report['robots_error']) ({{ $errors[$report['robots_error']] ?? 'خطای دریافت' }}) @endif
                    — وضعیت HTTP فایل، نه تفسیر قواعد robots.txt گوگل. HTML بدون اجرای JavaScript بررسی شده است.</p>
                @foreach($report['warnings'] as $warning)
                    <p class="small text-warning mb-1">{{ $warnings[$warning] ?? $warning }}</p>
                @endforeach
                @if(\Carbon\CarbonImmutable::parse($report['scanned_at'])->lt(now()->subDays(7)))
                    <p class="alert alert-warning mt-2">گزارش بیش از هفت روز قدمت دارد. برای ایجاد پیشنهادهای تازه دوباره بررسی کنید.</p>
                @elseif(config('seo-monitor.actions.enabled', true))
                    <form method="POST" action="{{ route($prefix . 'actions.refresh') }}" class="mt-2">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary">بروزرسانی مرکز اقدامات با این گزارش</button>
                    </form>
                @endif
            @endif
        @endif
    </div>

    @if($rows !== null && $report !== null)
        <div class="row">
            @foreach(['received' => 'پاسخ‌های HTTP کامل', 'analyzed' => 'HTML تحلیل‌شده', 'issue_count' => 'موارد نیازمند بررسی', 'isolated_count' => 'بدون ورودی مشاهده‌شده'] as $key => $label)
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="card-box pd-20"><small class="d-block text-muted">{{ $label }}</small><span class="h4">{{ $report[$key] }}</span></div>
                </div>
            @endforeach
        </div>
        <div class="card-box pd-20 mb-30">
            <ul class="nav nav-tabs mb-3">
                @foreach($tabs as $key => $label)
                    <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route($route, ['tab' => $key, 'q' => $query]) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            @if($tab === 'isolated')
                <p class="alert alert-info">این صفحات واجد شرایط، HTML پاسخ‌داده‌شده دارند اما در نمونه بررسی‌شده لینک مستقیم یا مسیر ورودی از تغییرمسیر مشاهده نشده است. این نتیجه اثبات صفحه یتیم در کل سایت نیست؛ لینک‌های بررسی‌نشده و JavaScript خارج از پوشش‌اند.</p>
                @if($report['roots_analyzed'] === 0)
                    <p class="text-warning">هیچ صفحه ورودی تحلیل نشده، بنابراین این بخش قابل ارزیابی نیست.</p>
                @endif
            @elseif($tab === 'issues')
                <p class="small text-muted">مشکلات HTTP مشاهده‌شده، تغییرمسیرهای نیازمند بررسی و اختلاف Canonical/Noindex فقط برای URLهای مورد انتظار فاز سیزدهم. این موارد تشخیص جایگاه یا ایندکس واقعی گوگل نیستند.</p>
            @endif
            <form method="GET" action="{{ route($route) }}" class="row align-items-end mb-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="form-group col-md-6">
                    <label for="crawl-search">جستجوی URL</label>
                    <input id="crawl-search" name="q" class="form-control" value="{{ $query }}" maxlength="200" dir="auto">
                </div>
                @if($tab !== 'issues')
                    <div class="form-group col-md-3">
                        <label for="crawl-status">نوع پاسخ</label>
                        <select id="crawl-status" name="status" class="form-control">
                            <option value="">همه</option>
                            @foreach(['2xx' => 'موفق', '3xx' => 'تغییرمسیرها', '4xx' => '۴۰۰', '5xx' => '۵۰۰', 'transport' => 'خطای اتصال'] as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="form-group col-md-3"><button class="btn btn-primary">اعمال فیلتر</button></div>
            </form>
            <div class="table-responsive">
                @if($tab === 'issues')
                    <table class="table table-sm">
                        <thead><tr><th>مورد نیازمند بررسی</th><th>URL</th><th>شواهد</th><th>اولویت</th></tr></thead>
                        <tbody>
                            @forelse($rows as $item)
                                <tr>
                                    <td>{{ $kinds[$item['kind']][0] ?? $item['kind'] }}</td>
                                    <td class="text-break"><a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" dir="ltr">{{ rawurldecode($item['url']) }}</a></td>
                                    <td>
                                        <span dir="ltr">HTTP {{ $item['evidence']['http_status'] ?? '—' }}</span>
                                        @if(isset($item['evidence']['redirect_state'])) <small class="d-block">{{ $redirect[$item['evidence']['redirect_state']] ?? $item['evidence']['redirect_state'] }}</small> @endif
                                        @if(isset($item['evidence']['canonical_state'])) <small class="d-block">Canonical: {{ $canonical[$item['evidence']['canonical_state']] ?? '—' }}</small> @endif
                                        @if($item['evidence']['noindex'] ?? false) <span class="badge badge-warning">Noindex</span> @endif
                                    </td>
                                    <td><span class="badge badge-{{ $item['priority'] >= 85 ? 'danger' : 'warning' }}">{{ $item['priority'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">در نمونه و فیلتر فعلی موردی ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                    <table class="table table-sm">
                        <thead><tr><th>URL</th><th>HTTP</th><th>تغییرمسیر</th><th>Canonical / Robots</th><th>لینک‌های مشاهده‌شده</th></tr></thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td class="text-break">
                                        <a href="{{ $row['url'] }}" target="_blank" rel="noopener noreferrer" dir="ltr">{{ rawurldecode($row['url']) }}</a>
                                        @if(isset($row['title_hash'])) <small class="d-block text-muted" dir="auto">{{ $row['title'] === '' ? 'عنوان خالی' : $row['title'] }}</small> @endif
                                        @if($row['expected']) <small class="d-block text-muted">مقصد مورد انتظار فاز ۱۳</small> @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $row['error'] !== null ? 'secondary' : ($row['status'] >= 500 ? 'danger' : ($row['status'] >= 300 ? 'warning' : 'success')) }}">{{ $row['status'] ?? '—' }}</span>
                                        @if($row['error']) <small class="d-block text-muted">{{ $errors[$row['error']] ?? 'ناقص' }}</small> @endif
                                    </td>
                                    <td>
                                        {{ $redirect[$row['redirect_state'] ?? ''] ?? '—' }}
                                        @if(count($row['redirect_chain']) > 1)
                                            <details><summary>مسیر تغییرمسیر</summary><ol class="small mb-0">@foreach($row['redirect_chain'] as $url)<li dir="ltr" class="text-break">{{ rawurldecode($url) }}</li>@endforeach</ol></details>
                                        @endif
                                        @if($row['redirect_final_status']) <small class="d-block">مقصد: {{ $row['redirect_final_status'] }}</small> @endif
                                    </td>
                                    <td>
                                        {{ $canonical[$row['canonical_state'] ?? ''] ?? 'بررسی نشده' }}
                                        @foreach($row['canonical_urls'] as $url)<small class="d-block text-break" dir="ltr">{{ rawurldecode($url) }}</small>@endforeach
                                        @if($row['noindex']) <span class="badge badge-warning">Noindex</span> @endif
                                        @if($row['nofollow']) <span class="badge badge-secondary">Nofollow</span> @endif
                                    </td>
                                    <td>
                                        <small class="d-block">ورودی مستقیم: {{ $row['incoming'] }} | با تغییرمسیر: {{ $row['incoming_via_redirect'] }} | خروجی: {{ $row['outgoing'] ?? 'نامشخص' }}</small>
                                        @if($row['incoming_from'] || $row['incoming_via_from'])
                                            <details><summary>مبدأهای نمونه</summary><ul class="small mb-0">@foreach(array_unique(array_merge($row['incoming_from'], $row['incoming_via_from'])) as $url)<li dir="ltr" class="text-break">{{ rawurldecode($url) }}</li>@endforeach</ul></details>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">صفحه‌ای در این انتخاب ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
            {{ $rows->links() }}
        </div>
    @endif
@endsection
