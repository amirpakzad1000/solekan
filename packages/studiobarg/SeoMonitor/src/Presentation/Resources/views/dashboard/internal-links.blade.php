@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'لینک‌سازی داخلی')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'internal-links';
        $contexts = ['article' => 'مقاله', 'service' => 'خدمت', 'page' => 'صفحه'];
        $tabs = ['suggestions' => 'فرصت‌های لینک‌سازی', 'reviews' => 'لینک‌های نیازمند بررسی', 'unlinked' => 'بدون ورودی مشاهده‌شده', 'pages' => 'صفحات بررسی‌شده'];
        $warnings = [
            'service_unavailable' => 'منبع خدمات در دسترس نبود.',
            'page_unavailable' => 'منبع صفحات در دسترس نبود.',
            'title_text_limited' => 'جستجوی عبارت عنوان در بعضی متن‌های بسیار طولانی به ابتدای متن محدود شده است.',
            'tags_unavailable' => 'خواندن برچسب‌های مشترک انجام نشد.',
            'body_not_inspected' => 'بدنه بعضی مقصدها (از جمله قالب‌های اختصاصی) بررسی نشده است.',
            'ambiguous_url' => 'URLهای مبهم و مشترک از نمونه کنار گذاشته شدند.',
            'article_link_check_unavailable' => 'بررسی مقصد لینک‌های مقاله ممکن نبود.',
        ];
        $linkStates = ['unresolved' => 'اسلاگ مقاله در بررسی محلی حل نشد؛ احتمال ریدایرکت وجود دارد.', 'not_public' => 'مقاله یا ترجمه مقصد عمومی نیست.'];
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h4 class="text-blue mb-1">لینک‌سازی داخلی</h4>
            <div class="d-flex flex-wrap">
                <a class="btn btn-sm btn-outline-secondary mr-2" href="{{ route($prefix . 'actions') }}">مرکز اقدامات</a>
                <a class="btn btn-sm btn-outline-secondary mr-2" href="{{ route($prefix . 'technical-crawl') }}">خزنده فنی</a>
                @if($state === 'ready')
                    <form method="POST" action="{{ route($route . '.scan') }}">
                        @csrf
                        <button class="btn btn-primary btn-sm">بررسی مجدد محتوا</button>
                    </form>
                @endif
            </div>
        </div>
        @if(session('link_error')) <p class="alert alert-warning">{{ session('link_error') }}</p> @endif
        @if(session('link_success')) <p class="alert alert-success">{{ session('link_success') }}</p> @endif
        @if($state !== 'ready')
            <p class="alert alert-info mb-0">{{ $state === 'disabled' ? 'گزارش لینک‌سازی غیرفعال است.' : 'ابتدا Migration لینک‌سازی داخلی را اجرا کنید.' }}</p>
        @elseif($report === null)
            <p class="text-muted mb-0">هنوز گزارشی وجود ندارد. بررسی محتوا را اجرا کنید.</p>
        @else
            <p class="small text-muted mb-1">زمان آخرین بررسی: <span dir="ltr">{{ $report['scanned_at'] }}</span></p>
            <p class="small text-muted mb-2">نمونه‌ای از محتوای ذخیره‌شده؛ نه Crawl کامل سایت. منو، فوتر، بخش‌های خودکار و سکشن‌های داینامیک خدمات بررسی نشده‌اند. نبود لینک ورودی مشاهده‌شده به معنی صفحه یتیم قطعی نیست.</p>
            @if(\Carbon\CarbonImmutable::parse($report['scanned_at'])->lt(now()->subDays(7)))
                <p class="alert alert-warning">گزارش بیش از هفت روز قدمت دارد. برای ارسال پیشنهادهای تازه دوباره بررسی کنید.</p>
            @elseif(config('seo-monitor.actions.enabled', true))
                <form method="POST" action="{{ route($prefix . 'actions.refresh') }}" class="mb-2">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary">بروزرسانی مرکز اقدامات با این گزارش</button>
                </form>
            @endif
            @foreach($report['warnings'] as $warning)
                <p class="small text-warning mb-1">{{ $warnings[$warning] ?? $warning }}</p>
            @endforeach
            <details class="mt-2">
                <summary>پوشش نمونه</summary>
                <ul class="mb-0 mt-2">
                    @foreach($report['coverage'] as $key => $coverage)
                        <li><span dir="ltr">{{ $key }}</span>: {{ $coverage['sampled'] }} رکورد، {{ $coverage['eligible'] ?? 0 }} مقصد واجد شرایط {{ $coverage['limited'] ? '— محدود به نمونه' : '' }}</li>
                    @endforeach
                </ul>
                <small class="text-muted">از {{ $report['unmatched_count'] }} مسیر خارج از نمونه، {{ $report['checked_article_paths'] }} مسیر مقاله با وضعیت اسلاگ بررسی شد (حداکثر ۶۰). مسیر خارج از نمونه لزوماً خطا نیست.</small>
            </details>
        @endif
    </div>

    @if($report !== null && $rows !== null)
        <div class="row">
            @foreach(['target_count' => 'مقصدهای مجاز', 'analyzed' => 'بدنه‌های بررسی‌شده', 'suggestion_count' => 'فرصت‌های منتخب', 'review_count' => 'موارد نیازمند بررسی'] as $key => $label)
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="card-box pd-20"><small class="text-muted d-block">{{ $label }}</small><span class="h4">{{ $report[$key] }}</span></div>
                </div>
            @endforeach
        </div>
        <div class="card-box pd-20 mb-30">
            <ul class="nav nav-tabs mb-3">
                @foreach($tabs as $key => $label)
                    <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route($route, ['tab' => $key, 'language' => $language, 'context' => $context]) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            <form method="GET" action="{{ route($route) }}" class="row align-items-end mb-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="form-group col-md-4">
                    <label for="link-language">زبان</label>
                    <select class="form-control" id="link-language" name="language">
                        <option value="">همه</option>
                        @foreach(['fa' => 'فارسی', 'en' => 'انگلیسی'] as $key => $label)
                            <option value="{{ $key }}" @selected($language === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="link-context">نوع {{ $tab === 'suggestions' ? 'مقصد' : 'صفحه' }}</label>
                    <select class="form-control" id="link-context" name="context">
                        <option value="">همه</option>
                        @foreach($contexts as $key => $label)
                            <option value="{{ $key }}" @selected($context === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4"><button class="btn btn-primary">اعمال فیلتر</button></div>
            </form>
            @if($tab === 'suggestions')
                <p class="small text-muted">پیشنهادها از مشاهده عنوان چندواژه‌ای مقصد در متن هم‌زبان یا برچسب مشترک واقعی به دست می‌آیند. برچسب مشترک به تنهایی فقط نشانه ارتباط است. انکرتکست پیشنهادی را در جمله مناسب بررسی کنید؛ پیشنهادها خودکار درج نمی‌شوند. حداکثر ۳ پیشنهاد برای هر مبدأ و ۱۰۰ مورد در گزارش.</p>
            @elseif($tab === 'unlinked' && $report['analyzed'] === 0)
                <p class="alert alert-info">هیچ بدنه‌ای بررسی نشده؛ نبود ورودی قابل ارزیابی نیست.</p>
            @elseif($tab === 'reviews')
                <p class="small text-muted">نتیجه بر اساس اسلاگ و وضعیت انتشار مقاله است، نه پاسخ HTTP. پیش از اصلاح، URL و ریدایرکت‌ها را بررسی کنید. حداکثر ۱۰۰ مورد.</p>
            @endif
            <div class="table-responsive">
                <table class="table table-sm">
                    @if($tab === 'suggestions')
                        <thead><tr><th>از صفحه</th><th>به صفحه</th><th>انکرتکست پیشنهادی</th><th>دلیل پیشنهاد</th><th>ورودی مشاهده‌شده مقصد</th><th>اولویت</th></tr></thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td class="text-break"><a href="{{ $row['source']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $row['source']['title'] }}</a><small class="d-block" dir="ltr">{{ $row['source']['path'] }}</small></td>
                                    <td class="text-break"><a href="{{ $row['target']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $row['target']['title'] }}</a><small class="d-block">{{ $contexts[$row['target']['context']] ?? $row['target']['context'] }}</small></td>
                                    <td>{{ $row['anchor'] }}</td><td>
                                        @if($row['title_mentioned']) <span class="d-block">عنوان در متن</span> @endif
                                        @if($row['shared_tags']) <span class="d-block">{{ $row['shared_tags'] }} برچسب مشترک</span> @endif
                                    </td><td>{{ $row['incoming'] }}</td><td>{{ $row['priority'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">پیشنهاد منطبق با این نمونه و فیلتر ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    @elseif($tab === 'reviews')
                        <thead><tr><th>صفحه مبدأ</th><th>مسیر مقصد</th><th>وضعیت بررسی</th></tr></thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr><td><a href="{{ $row['source']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $row['source']['title'] }}</a></td><td class="text-break" dir="ltr">{{ $row['path'] }}</td><td>{{ $linkStates[$row['state']] ?? $row['state'] }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">موردی در بررسی محدود ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    @else
                        <thead><tr><th>صفحه</th><th>نوع / زبان</th><th>ورودی از نمونه</th><th>خروجی به نمونه</th></tr></thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td class="text-break"><a href="{{ $row['url'] }}" target="_blank" rel="noopener noreferrer">{{ $row['title'] }}</a><small class="d-block" dir="ltr">{{ $row['path'] }}</small></td>
                                    <td>{{ $contexts[$row['context']] ?? $row['context'] }} / {{ $row['locale'] }}</td>
                                    <td>{{ $row['incoming'] }}
                                        @if($row['incoming_from'])
                                            <details><summary>مبدأها (حداکثر ۵)</summary><ul class="small mb-0">@foreach($row['incoming_from'] as $path)<li dir="ltr" class="text-break">{{ $path }}</li>@endforeach</ul></details>
                                        @endif
                                    </td>
                                    <td>{{ $row['outgoing'] ?? 'بررسی نشده' }}
                                        @if($row['outgoing_to'])
                                            <details><summary>مقصدها (حداکثر ۵)</summary><ul class="small mb-0">@foreach($row['outgoing_to'] as $path)<li dir="ltr" class="text-break">{{ $path }}</li>@endforeach</ul></details>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">صفحه‌ای در این انتخاب مشاهده نشد.</td></tr>
                            @endforelse
                        </tbody>
                    @endif
                </table>
            </div>
            {{ $rows->links() }}
        </div>
    @endif
@endsection
