@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', 'پایش وضعیت ایندکس گوگل')

@section('content')
    @php
        $prefix = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.';
        $route = $prefix . 'url-inspection';
        $labels = [
            'indexed' => 'ایندکس شده',
            'not_indexed' => 'ایندکس نشده / مستثنی',
            'unknown' => 'وضعیت نامشخص',
            'pending' => 'بدون نتیجه',
        ];
        $badges = ['indexed' => 'success', 'not_indexed' => 'warning', 'unknown' => 'secondary', 'pending' => 'secondary'];
    @endphp
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="text-blue mb-1">پایش ایندکس گوگل</h4>
                <p class="text-muted mb-0">آخرین وضعیت گزارش‌شده توسط Google URL Inspection؛ نه تست زنده صفحه</p>
            </div>
            <div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'index') }}">مانیتورینگ سئو</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'search-console') }}">عملکرد جست‌وجو</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route($prefix . 'actions', $url ? ['url' => $url] : []) }}">اقدامات پیشنهادی</a>
            </div>
        </div>
        @if(session('inspection_success'))
            <div class="alert alert-success" role="status">{{ session('inspection_success') }}</div>
        @endif
        @if(session('inspection_error'))
            <div class="alert alert-warning" role="alert">{{ session('inspection_error') }}</div>
        @endif
        @if($property)
            <p class="text-break" dir="ltr">{{ $property }}</p>
        @endif
        @if($state !== 'ready')
            <div class="alert alert-info mb-0">
                @switch($state)
                    @case('disabled') پایش ایندکس فعال نیست. در حالت غیرفعال هیچ درخواستی به گوگل ارسال نمی‌شود. @break
                    @case('invalid_property') شناسه Property را در تنظیمات اصلاح کنید. @break
                    @default ابتدا Migration جدید را اجرا کنید. @break
                @endswitch
            </div>
        @else
            <form method="POST" action="{{ route($prefix . 'url-inspection.inspect') }}">
                @csrf
                <div class="row align-items-end">
                    <div class="form-group col-lg-9">
                        <label for="inspection-url">آدرس دقیق عمومی برای بررسی</label>
                        <input id="inspection-url" class="form-control" type="url" name="url" dir="ltr" maxlength="8192" required value="{{ old('url', $url) }}" placeholder="https://example.com/page">
                        @error('url') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group col-lg-3">
                        <button class="btn btn-primary" type="submit" @disabled($data['remaining'] === 0)>بررسی با گوگل</button>
                    </div>
                </div>
            </form>
            @if(!$urlEligible)
                <p class="alert alert-warning mb-2">این آدرس داخل Property عمومی پیکربندی‌شده نیست؛ آدرس دامنه اصلی را دقیق وارد کنید. آدرس لوکال به گوگل ارسال نمی‌شود.</p>
            @endif
            <p class="text-muted small mb-0">بودجه محلی امروز (UTC): {{ $data['remaining'] }} از {{ $limit }} درخواست باقی‌مانده. فاصله دو بررسی یک آدرس حداقل ۱۵ دقیقه است. بودجه مستقل از سهمیه مصرف‌شده در دیگر ابزارهاست.</p>
        @endif
    </div>

    @if($data !== null)
        <div class="row mb-10">
            @foreach($labels as $key => $label)
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="card-box pd-20">
                        <small class="d-block text-muted">{{ $label }}</small>
                        <strong class="h4" dir="ltr">{{ number_format($data['stats'][$key]) }}</strong>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-muted small">این اعداد فقط URLهای ثبت‌شده در پایش هستند، نه همه صفحات سایت. {{ $data['managed'] }} هدف از منابع سئوی سایت شناسایی شده و {{ $data['mismatches'] }} مورد اختلاف Canonical ثبت شده است.</p>
        <div class="card-box pd-20 mb-30">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h5>آخرین نتایج ذخیره‌شده</h5>
                <form method="GET" action="{{ route($route) }}" class="form-inline">
                    @if($url)
                        <input type="hidden" name="url" value="{{ $url }}">
                    @endif
                    <label class="sr-only" for="inspection-status">فیلتر وضعیت</label>
                    <select class="form-control form-control-sm mr-2" id="inspection-status" name="status">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($labels as $key => $label)
                            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                        @endforeach
                        <option value="mismatch" @selected($status === 'mismatch')>اختلاف Canonical</option>
                    </select>
                    <button class="btn btn-sm btn-outline-primary mr-2" type="submit">فیلتر</button>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route($route) }}">همه آدرس‌ها</a>
                </form>
            </div>
            @if($url)
                <p class="text-break small" dir="ltr">{{ $url }}</p>
            @endif
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>آدرس / منبع</th><th>وضعیت گوگل</th><th>آخرین نتیجه موفق</th><th>جزئیات</th></tr></thead>
                    <tbody>
                        @forelse($data['rows'] as $row)
                            @php $key = $row->status ?? 'pending'; @endphp
                            <tr>
                                <td class="text-break">
                                    <a dir="ltr" href="{{ route($route, ['url' => $row->url]) }}">{{ $row->url }}</a>
                                    <small class="d-block text-muted">{{ $row->managed ? ($row->context ?? 'هدف پایش') : 'خارج از فهرست فعلی پایش' }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $badges[$key] ?? 'secondary' }}">{{ $labels[$key] ?? $labels['unknown'] }}</span>
                                    @if($row->canonical_mismatch)
                                        <span class="badge badge-warning">اختلاف Canonical</span>
                                    @endif
                                    @if($row->last_error)
                                        <small class="d-block text-warning">آخرین درخواست ناموفق؛ نتیجه قبلی حفظ شده است.</small>
                                    @elseif($row->last_attempted_at && (!$row->checked_at || $row->last_attempted_at > $row->checked_at))
                                        <small class="d-block text-muted">آخرین تلاش هنوز نتیجه ثبت‌شده ندارد.</small>
                                    @endif
                                </td>
                                <td dir="ltr">{{ $row->checked_at ?? '—' }}</td>
                                <td>
                                    <details>
                                        <summary>مشاهده</summary>
                                        <dl class="small mb-0 mt-2">
                                            @foreach([
                                                'آخرین تلاش' => $row->last_attempted_at,
                                                'Verdict' => $row->verdict,
                                                'Coverage' => $row->coverage_state,
                                                'Indexing state' => $row->indexing_state,
                                                'Robots.txt' => $row->robots_txt_state,
                                                'Page fetch' => $row->page_fetch_state,
                                                'Last crawl' => $row->last_crawl_time,
                                                'Crawled as' => $row->crawled_as,
                                                'Google canonical' => $row->google_canonical,
                                                'User canonical' => $row->user_canonical,
                                            ] as $label => $value)
                                                <dt>{{ $label }}</dt><dd class="text-break" dir="auto">{{ $value ?? '—' }}</dd>
                                            @endforeach
                                        </dl>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">برای این فیلتر نتیجه‌ای ثبت نشده است. نبود نتیجه به معنی عدم ایندکس نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data['rows']->links('pagination::bootstrap-4') }}
            <small class="text-muted">اختلاف Canonical نشانه‌ای برای بررسی است، نه الزاماً خطا. نتیجه گوگل ممکن است از نسخه فعلی صفحه قدیمی‌تر باشد. بررسی، درخواست ایندکس یا تغییر صفحه انجام نمی‌دهد.</small>
        </div>
    @endif
@endsection
