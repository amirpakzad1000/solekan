@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', __('seo-monitor::seo-monitor.dashboard_title'))

@section('breadcrumb')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-md-6 col-sm-12">
            <div class="title">
                <h4 class="text-blue mb-0">{{ __('seo-monitor::seo-monitor.dashboard_heading') }}</h4>
            </div>
            <nav aria-label="breadcrumb" role="navigation">
                <ol class="breadcrumb">
                    @if(Route::has('dashboard'))
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('seo-monitor::seo-monitor.breadcrumb_home') }}</a></li>
                    @endif
                    <li class="breadcrumb-item active" aria-current="page">{{ __('seo-monitor::seo-monitor.breadcrumb_monitor') }}</li>
                </ol>
            </nav>
        </div>
        <div class="col-md-6 col-sm-12 text-right d-flex align-items-center justify-content-end gap-2">
            <a class="btn btn-outline-primary btn-sm mr-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.search-console') }}">سرچ کنسول</a>
            <a class="btn btn-outline-primary btn-sm mr-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.url-inspection') }}">پایش ایندکس</a>
            <a class="btn btn-outline-primary btn-sm mr-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.actions') }}">مرکز اقدامات</a>
            <a class="btn btn-outline-primary btn-sm mr-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.internal-links') }}">لینک‌سازی داخلی</a>
            <a class="btn btn-outline-primary btn-sm mr-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.technical-crawl') }}">خزنده فنی</a>
            <span class="text-muted font-14 mr-3">{{ __('seo-monitor::seo-monitor.last_scan') }}: {{ $snapshot->scannedAt->format('Y-m-d H:i') }}</span>
            <form method="POST" action="{{ route('admin.seo-monitor.scan') }}" class="mb-0 mr-2">
                @csrf
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="icon-copy dw dw-search mr-1"></i> {{ __('seo-monitor::seo-monitor.actions.run_scan') }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.seo-monitor.clear-cache') }}" class="mb-0">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="icon-copy dw dw-refresh mr-1"></i> {{ __('seo-monitor::seo-monitor.actions.clear_cache') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('content')
@php
    $idx = $snapshot->indexHealth;
    $sitemap = $snapshot->sitemapIntegrity;
    $canonical = $snapshot->canonicalDrift;
    $jsonLd = $snapshot->jsonLdHealth;
    $links = $snapshot->internalLinksHealth;

    $totalIndexable = $idx->totalIndexable;
    $totalUrls = $sitemap->totalUrls;

    // Scores (0-100)
    $thinTotal = $sitemap->thinUrlsInSitemap;
    $sitemapScore = $totalUrls > 0 ? max(0, 100 - round(($thinTotal / $totalUrls) * 100)) : 100;
    $canonicalScore = max(0, min(100, (float) (100 - $canonical->fallbackPercentage)));
    $jsonLdTotal = $jsonLd->validJsonLd + $jsonLd->invalidJsonLd + $jsonLd->missingJsonLd;
    $jsonLdScore = $jsonLdTotal > 0 ? round(($jsonLd->validJsonLd / $jsonLdTotal) * 100) : 100;
    $internalTotal = $links->totalWithLinks + $links->pagesWithoutParents;
    $internalScore = $internalTotal > 0 ? round(($links->totalWithLinks / $internalTotal) * 100) : 100;

    // Dynamic Context Charts
    $indexChartCategories = [];
    $indexChartSeries = [];
    foreach ($idx->contexts as $contextStats) {
        $indexChartCategories[] = $contextStats['label'] . ' (Index)';
        $indexChartSeries[] = $contextStats['indexable'];
        $indexChartCategories[] = $contextStats['label'] . ' (Noindex)';
        $indexChartSeries[] = $contextStats['noindex'];
    }

    $urlsDonutLabels = [];
    $urlsDonutSeries = [];
    foreach ($sitemap->contexts as $contextStats) {
        $urlsDonutLabels[] = $contextStats['label'];
        $urlsDonutSeries[] = $contextStats['total'];
    }
@endphp
@if(!empty($historyNotice))
    <div class="alert alert-warning">
        در آخرین مقایسه ذخیره‌شده ({{ $historyNotice['at'] }})، {{ $historyNotice['count'] }} مورد نیازمند بازبینی جدید ثبت شده است.
        <a class="alert-link" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.crawl-history', ['baseline' => $historyNotice['baseline'], 'current' => $historyNotice['current'], 'kind' => 'new']) }}">مشاهده تغییرات</a>
    </div>
@endif

<div class="seo-dashboard">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
    @endif

    {{-- 1. High-Level SEO Health Scores (Lighthouse Radial Style) --}}
    <div class="row mb-30">
        <div class="col-12 mb-10">
            <h5 class="text-blue"><i class="icon-copy dw dw-pie-chart mr-1"></i> امتیازهای سلامت سئو (SEO Health Scores)</h5>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20 text-center">
                <div class="font-14 weight-600 text-secondary mb-2">سلامت سایت‌مپ</div>
                <div id="seo-score-sitemap" style="min-height: 140px;"></div>
                <small class="text-muted">{{ $thinTotal }} نشت noindex در نقشه</small>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20 text-center">
                <div class="font-14 weight-600 text-secondary mb-2">تطابق کانونیکال</div>
                <div id="seo-score-canonical" style="min-height: 140px;"></div>
                <small class="text-muted">{{ $canonical->fallbackPercentage }}% استفاده از Fallback</small>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20 text-center">
                <div class="font-14 weight-600 text-secondary mb-2">داده‌های ساختاریافته (JSON-LD)</div>
                <div id="seo-score-jsonld" style="min-height: 140px;"></div>
                <small class="text-muted">{{ $jsonLd->invalidJsonLd }} اسکیما نامعتبر</small>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20 text-center">
                <div class="font-14 weight-600 text-secondary mb-2">شبکه لینک‌های داخلی</div>
                <div id="seo-score-internal" style="min-height: 140px;"></div>
                <small class="text-muted">{{ $links->brokenLinkCandidates }} لینک مشکوک به شکستگی</small>
            </div>
        </div>
    </div>

    {{-- 2. Index Health & Distribution --}}
    <div class="row mb-30">
        <div class="col-12 mb-10">
            <h5 class="text-blue"><i class="icon-copy dw dw-analytics-1 mr-1"></i> وضعیت ایندکس صفحات (Index Health)</h5>
        </div>
        <div class="col-xl-4 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20 widget-style3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="widget-data">
                        <div class="weight-700 font-28 text-dark">{{ number_format($totalIndexable) }}</div>
                        <div class="font-14 text-secondary weight-500">صفحات قابل ایندکس (Indexable)</div>
                        <div class="font-12 text-muted mt-1">شامل مقالات، خدمات و پروژه‌ها</div>
                    </div>
                    <div class="widget-icon">
                        <div class="icon" style="color: #09cc7f;"><i class="icon-copy fa fa-check-circle"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-8 col-md-6 mb-20">
            <div class="card-box height-100-p pd-20">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="font-14 weight-600 text-secondary">توزیع وضعیت ایندکس بر اساس موجودیت‌ها</span>
                </div>
                <div id="seo-index-bar" style="min-height: 200px;"></div>
            </div>
        </div>
    </div>

    {{-- 3. Sitemap & Canonical Coverage --}}
    <div class="row mb-30">
        <div class="col-xl-6 col-lg-6 mb-20">
            <div class="card-box height-100-p pd-20">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="font-14 weight-600 text-secondary">توزیع آدرس‌ها در نقشه سایت (Sitemap URLs)</span>
                </div>
                <div class="row align-items-center">
                    <div class="col-7">
                        <div id="seo-urls-donut" style="min-height: 220px;"></div>
                    </div>
                    <div class="col-5">
                        <div class="text-center mb-3">
                            <div class="weight-700 font-28 text-dark">{{ number_format($totalUrls) }}</div>
                            <div class="font-12 text-secondary">کل آدرس‌های نقشه</div>
                        </div>
                        <ul class="list-unstyled font-12 mb-0">
                            @forelse($sitemap->contexts as $contextStats)
                            <li class="d-flex justify-content-between py-1 border-bottom">
                                <span><i class="fa fa-circle text-primary font-10 mr-1"></i> {{ $contextStats['label'] }}:</span>
                                <span class="weight-600">{{ number_format($contextStats['total']) }}</span>
                            </li>
                            @empty
                            <li class="text-muted py-1">-</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6 mb-20">
            <div class="card-box height-100-p pd-20">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="font-14 weight-600 text-secondary">تحلیل دریفت آدرس‌های کانونیکال (Canonical Drift)</span>
                </div>
                <div class="row align-items-center">
                    <div class="col-6 text-center">
                        <div id="seo-canonical-radial" style="min-height: 180px;"></div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light border-radius-4 mb-2">
                            <div class="font-12 text-secondary">کانونیکال اختصاصی (Self):</div>
                            <div class="weight-700 font-20 text-success">{{ number_format($canonical->selfCanonicalCount) }}</div>
                        </div>
                        <div class="p-3 bg-light border-radius-4">
                            <div class="font-12 text-secondary">کانونیکال جایگزین (Fallback):</div>
                            <div class="weight-700 font-20 text-warning">{{ number_format($canonical->fallbackCanonicalCount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Recent Alerts Table --}}
    <div class="row mb-30">
        <div class="col-12">
            <div class="card-box mb-0">
                <div class="pd-20 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="text-blue mb-0"><i class="icon-copy dw dw-warning mr-1"></i> هشدارهای اخیر سئو</h5>
                    <a href="{{ route('admin.seo-monitor.alerts') }}" class="btn btn-sm btn-outline-primary">مشاهده همه هشدارها</a>
                </div>
                <div class="pb-20 pt-0">
                    @if(empty($alerts))
                    <div class="text-center py-4">
                        <p class="text-success mb-0"><i class="fa fa-check-circle mr-1"></i> هیچ هشدار فعالی یافت نشد. وضعیت سئو عالی است!</p>
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>سطح اهمیت</th>
                                    <th>نوع هشدار</th>
                                    <th>موجودیت مرتبط</th>
                                    <th>پیام</th>
                                    <th>زمان تشخیص</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(array_slice($alerts, 0, 10) as $alert)
                                <tr>
                                    <td>
                                        @if($alert->severity()->value === 'critical')
                                            <span class="badge badge-danger">بحرانی</span>
                                        @elseif($alert->severity()->value === 'high')
                                            <span class="badge badge-warning">بالا</span>
                                        @elseif($alert->severity()->value === 'medium')
                                            <span class="badge badge-info">متوسط</span>
                                        @else
                                            <span class="badge badge-secondary">پایین</span>
                                        @endif
                                    </td>
                                    <td><code>{{ $alert->type()->value }}</code></td>
                                    <td>
                                        @if($alert->seoableType())
                                            <span class="badge badge-outline-secondary">{{ class_basename($alert->seoableType()) }}</span>
                                        @else
                                            <span class="text-muted">سیستمی</span>
                                        @endif
                                    </td>
                                    <td>{{ $alert->message() }}</td>
                                    <td>{{ $alert->detectedAt()->format('Y-m-d H:i') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Top Fallback Canonical Pages --}}
    @if(!empty($snapshot->canonicalDrift->topFallbackPages))
    <div class="row">
        <div class="col-12">
            <div class="card-box mb-30">
                <div class="pd-20 border-bottom">
                    <h5 class="text-blue mb-0">صفحات اصلی دارای کانونیکال پیش‌فرض (Fallback)</h5>
                </div>
                <div class="pb-20 pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>اسلاگ (Slug)</th>
                                    <th>بخش (Context)</th>
                                    <th>آدرس کانونیکال</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($snapshot->canonicalDrift->topFallbackPages as $page)
                                <tr>
                                    <td><code>{{ $page['slug'] }}</code></td>
                                    <td><span class="badge badge-info">{{ $page['context'] }}</span></td>
                                    <td><small class="text-muted">{{ $page['canonical'] }}</small></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/seo-monitor/apexcharts.css') }}">
@endpush

@push('js')
<script src="{{ asset('vendor/seo-monitor/apexcharts.min.js') }}"></script>
<script>
(function() {
    if (typeof ApexCharts === 'undefined') return;

    var indexCategories = @json($indexChartCategories ?? []);
    var indexSeries = @json($indexChartSeries ?? []);

    // Index bar
    var elBar = document.getElementById('seo-index-bar');
    if (elBar && Array.isArray(indexSeries) && indexSeries.length > 0) {
        new ApexCharts(elBar, {
            series: [{ name: 'تعداد صفحات', data: indexSeries }],
            chart: { type: 'bar', height: 200, toolbar: { show: false } },
            plotOptions: { bar: { columnWidth: '45%', borderRadius: 4, distributed: true } },
            colors: ['#09cc7f', '#ffaa00', '#1b00ff', '#667eea', '#00b4d8', '#ef476f', '#06d6a0', '#8338ec', '#fb5607', '#3a86ff', '#ff006e', '#118ab2', '#073b4c', '#ffd166'],
            dataLabels: { enabled: true },
            xaxis: { categories: indexCategories },
            legend: { show: false }
        }).render();
    }

    var donutSeries = @json(array_values($urlsDonutSeries ?? []));
    var donutLabels = @json($urlsDonutLabels ?? []);

    // Sitemap donut
    var elDonut = document.getElementById('seo-urls-donut');
    if (elDonut && Array.isArray(donutSeries) && donutSeries.length > 0) {
        new ApexCharts(elDonut, {
            series: donutSeries,
            chart: { type: 'donut', height: 220 },
            labels: donutLabels,
            colors: ['#1b00ff', '#09cc7f', '#ffaa00', '#00b4d8', '#ef476f', '#8338ec', '#fb5607'],
            legend: { show: false },
            dataLabels: { enabled: true }
        }).render();
    }

    // Radial Health Scores
    function renderRadial(id, val, color) {
        var el = document.getElementById(id);
        if (!el) return;
        var c = val >= 80 ? '#09cc7f' : (val >= 50 ? '#ffaa00' : '#ff5370');
        new ApexCharts(el, {
            series: [val],
            chart: { type: 'radialBar', height: 140 },
            plotOptions: { radialBar: { hollow: { size: '60%' }, dataLabels: { value: { fontSize: '18px', formatter: function(v) { return v + '%'; } } } } },
            colors: [c]
        }).render();
    }

    renderRadial('seo-score-sitemap', {{ (int) $sitemapScore }});
    renderRadial('seo-score-canonical', {{ (int) $canonicalScore }});
    renderRadial('seo-score-jsonld', {{ (int) $jsonLdScore }});
    renderRadial('seo-score-internal', {{ (int) $internalScore }});

    // Canonical Compliance Radial
    var canonEl = document.getElementById('seo-canonical-radial');
    if (canonEl) {
        var cVal = {{ (int) $canonicalScore }};
        var cCol = cVal >= 75 ? '#09cc7f' : (cVal >= 45 ? '#ffaa00' : '#ff5370');
        new ApexCharts(canonEl, {
            series: [cVal],
            chart: { type: 'radialBar', height: 180 },
            plotOptions: { radialBar: { hollow: { size: '65%' }, dataLabels: { value: { fontSize: '22px', formatter: function(v) { return v + '%'; } } } } },
            colors: [cCol]
        }).render();
    }
})();
</script>
@endpush
