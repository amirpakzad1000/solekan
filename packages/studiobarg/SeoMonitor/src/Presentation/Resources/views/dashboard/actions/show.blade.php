@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'جزئیات اقدام سئو')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'actions';
        $statuses = trans('seo-monitor::actions.statuses', [], 'fa');
        $kinds = trans('seo-monitor::actions.kinds', [], 'fa');
        $evidenceNames = trans('seo-monitor::actions.evidence', [], 'fa');
        $kind = $kinds[$item->kind] ?? [$item->kind, 'شواهد ثبت‌شده را بررسی کنید.'];
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <h4 class="text-blue mb-0">{{ $kind[0] }}</h4>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route($route) }}">بازگشت به اقدامات</a>
        </div>
        <p class="text-break" dir="auto">{{ $item->label }}</p>
        <p><span class="badge badge-info">{{ $statuses[$item->status] }}</span> <span class="text-muted">اولویت داخلی: {{ $item->priority }}/100</span></p>
        <p>{{ $kind[1] }}</p>
        @if(session('action_success')) <div class="alert alert-success">{{ session('action_success') }}</div> @endif
        @if(session('action_error')) <div class="alert alert-warning">{{ session('action_error') }}</div> @endif
        @if($item->kind === 'article_review' && Route::has('admin.articles.health.show'))
            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.articles.health.show', ['article' => $item->evidence['article_id'], 'language' => $item->evidence['locale']]) }}">گزارش سلامت مقاله</a>
        @elseif(in_array($item->kind, ['contextual_link_opportunity', 'contextual_link_review'], true))
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'internal-links', ['language' => $item->evidence['locale'] ?? null]) }}">گزارش لینک‌سازی داخلی</a>
        @elseif(in_array($item->kind, ['crawl_http_error', 'crawl_redirect_review', 'crawl_meta_review', 'crawl_title_review'], true))
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'technical-crawl', ['q' => $item->url]) }}">گزارش خزنده فنی</a>
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'crawl-history', ['q' => mb_substr($item->url ?? '', 0, 200)]) }}">تاریخچه این URL</a>
        @elseif($item->kind === 'keyword_overlap')
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'search-console', ['keyword' => $item->target]) }}">صفحات مرتبط با عبارت</a>
        @elseif(in_array($item->kind, ['index_review', 'google_canonical_review'], true))
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'url-inspection', ['url' => $item->url]) }}">گزارش ایندکس</a>
        @elseif($item->scope === 'gsc' && $item->url)
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'search-console', ['page' => $item->url]) }}">گزارش عملکرد صفحه</a>
        @else
            <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'alerts') }}">هشدارهای فنی</a>
        @endif
        @if($item->url)
            <p class="small text-muted text-break mt-2 mb-0" dir="ltr">{{ $item->url }}</p>
        @endif
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card-box pd-20 mb-30">
                <h5 class="mb-3">شواهد آخرین پیشنهاد</h5>
                <dl class="row small mb-0">
                    @foreach($item->evidence as $key => $value)
                        <dt class="col-sm-5">{{ $evidenceNames[$key] ?? $key }}</dt>
                        <dd class="col-sm-7 text-break" dir="auto">
                            @if(is_array($value))
                                {{ implode('، ', $value) ?: '—' }}
                            @elseif(is_bool($value))
                                {{ $value ? 'بله' : 'خیر' }}
                            @else
                                {{ $value ?? '—' }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
                <small class="text-muted d-block">آخرین تشخیص در صف: <span dir="ltr">{{ $item->last_detected_at }}</span>. شواهد ممکن است تاریخی یا نمونه‌ای باشند؛ قبل از تغییر صفحه بررسی کنید.</small>
            </div>
            <div class="card-box pd-20 mb-30">
                <h5 class="mb-3">ارزیابی نتیجه</h5>
                @switch($evaluation['state'])
                    @case('not_completed')
                        <p class="text-muted">پس از انجام کار می‌توانید نتیجه را ثبت کنید. برای مقایسه عملکرد گوگل، ابتدا اقدام را در حال انجام قرار دهید تا خط مبنا ذخیره شود.</p>
                        @if($item->baseline)
                            <p class="small">خط مبنا ذخیره شده است: <span dir="ltr">{{ $item->baseline['from'] }} – {{ $item->baseline['to'] }}</span></p>
                        @endif
                        @break
                    @case('no_baseline')
                        <p class="alert alert-info">قبل از شروع کار، داده کامل ۲۸ روزه این صفحه در دسترس نبود یا شروع ثبت نشده است. نتیجه خودکار قابل مقایسه نیست؛ ارزیابی دستی را ثبت کنید.</p>
                        @break
                    @case('waiting_window')
                    @case('missing_data')
                        <p class="alert alert-info">{{ $evaluation['state'] === 'waiting_window' ? 'در انتظار کامل و نهایی شدن بازه ۲۸ روزه پس از انجام کار.' : 'داده کامل برای بازه بعد از اقدام موجود نیست؛ روزهای بدون داده صفر فرض نمی‌شوند.' }}
                            <span dir="ltr">{{ $evaluation['from'] }} – {{ $evaluation['to'] }}</span>
                        </p>
                        @break
                    @case('observed')
                        <p class="small">قبل: <span dir="ltr">{{ $evaluation['before']['from'] }} – {{ $evaluation['before']['to'] }}</span> | بعد: <span dir="ltr">{{ $evaluation['after']['from'] }} – {{ $evaluation['after']['to'] }}</span></p>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>شاخص</th><th>خط مبنا</th><th>بعد از انجام</th><th>تغییر</th></tr></thead>
                                <tbody>
                                    @foreach(['clicks' => ['کلیک', 0], 'impressions' => ['نمایش', 0], 'ctr' => ['CTR (واحد درصد)', 2], 'position' => ['میانگین جایگاه', 2]] as $key => [$label, $decimals])
                                        @php
                                            $before = $evaluation['before'][$key];
                                            $after = $evaluation['after'][$key];
                                        @endphp
                                        <tr><td>{{ $label }}</td><td dir="ltr">{{ $before === null ? '—' : number_format($before, $decimals) }}</td><td dir="ltr">{{ $after === null ? '—' : number_format($after, $decimals) }}</td><td dir="ltr">{{ $before === null || $after === null ? '—' : number_format($after - $before, $decimals) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted">این مقایسه مشاهده‌ای است و اثبات نمی‌کند که تغییرات فقط ناشی از این اقدام بوده‌اند.</small>
                        @break
                    @case('waiting_inspection')
                        <p class="alert alert-info">منتظر پاسخ قابل تفسیر گوگل و Crawl بعد از زمان انجام اقدام هستیم. گزارش ایندکس صفحه را دوباره بررسی کنید.</p>
                        @break
                    @case('inspection_observed')
                        <p class="alert alert-{{ $evaluation['issue_remains'] ? 'warning' : 'success' }}">{{ $evaluation['issue_remains'] ? 'در پاسخ جدید همچنان نشانه مشکل دیده می‌شود.' : 'در آخرین پاسخ بعد از Crawl جدید، مشکل مورد بررسی مشاهده نشد.' }}</p>
                        <small>آخرین Crawl: <span dir="ltr">{{ $evaluation['last_crawl_time'] }}</span></small>
                        @break
                    @default
                        <p class="text-muted">برای این نوع اقدام، نتیجه را با گزارش مرتبط و بررسی انسانی ثبت کنید.</p>
                @endswitch
                @if($item->status === 'completed')
                    <form method="POST" action="{{ route($route . '.review', $item->id) }}" class="mt-3">
                        @csrf
                        <label for="assessment">یادداشت ارزیابی و مشاهدات</label>
                        <textarea id="assessment" name="assessment" class="form-control mb-2" required maxlength="2000" rows="3">{{ old('assessment') }}</textarea>
                        @error('assessment') <div class="text-danger">{{ $message }}</div> @enderror
                        <button class="btn btn-sm btn-outline-primary">ثبت ارزیابی و شواهد فعلی</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-box pd-20 mb-30">
                <h5 class="mb-3">مدیریت اقدام</h5>
                <p class="small text-muted">شروع: {{ $item->started_at ?? '—' }} | انجام: {{ $item->completed_at ?? '—' }}</p>
                <form method="POST" action="{{ route($route . '.transition', $item->id) }}">
                    @csrf
                    <input type="hidden" name="expected_status" value="{{ $item->status }}">
                    <div class="form-group">
                        <label for="action-next">وضعیت بعدی</label>
                        <select id="action-next" name="status" class="form-control" required>
                            @foreach($transitions as $next)
                                <option value="{{ $next }}">{{ $statuses[$next] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="action-note">یادداشت تصمیم (برای پایان، صرف‌نظر یا بازگشایی ضروری)</label>
                        <textarea id="action-note" name="note" class="form-control" maxlength="2000" rows="4">{{ old('note') }}</textarea>
                        @error('note') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <button class="btn btn-primary btn-block">ثبت وضعیت</button>
                </form>
            </div>
            <div class="card-box pd-20 mb-30">
                <h5 class="mb-3">تاریخچه اقدام</h5>
                @forelse($events as $event)
                    <div class="border-bottom pb-3 mb-3">
                        <strong>{{ $event->from_status === $event->to_status ? 'ارزیابی ثبت‌شده' : ($statuses[$event->from_status] . ' ← ' . $statuses[$event->to_status]) }}</strong>
                        <small class="d-block text-muted" dir="ltr">{{ $event->created_at }}</small>
                        @if($event->note) <p class="text-break mb-1">{{ $event->note }}</p> @endif
                        <small class="text-muted">شناسه ثبت‌کننده: {{ $event->actor_id }}</small>
                        @if($event->details)
                            <details>
                                <summary class="small">شواهد در زمان ثبت</summary>
                                <pre class="small text-break" dir="ltr">{{ json_encode(json_decode($event->details, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endif
                    </div>
                @empty
                    <p class="text-muted mb-0">هنوز تصمیمی ثبت نشده است.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
