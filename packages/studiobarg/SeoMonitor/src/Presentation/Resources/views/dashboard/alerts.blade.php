@extends(config('seo-monitor.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'SeoMonitor::layouts.standalone'))

@section('title', __('seo-monitor::seo-monitor.alerts_title'))

@section('breadcrumb')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-md-6 col-sm-12">
            <div class="title">
                <h4 class="text-blue mb-0">{{ __('seo-monitor::seo-monitor.alerts_heading') }}</h4>
            </div>
            <nav aria-label="breadcrumb" role="navigation">
                <ol class="breadcrumb">
                    @if(Route::has('dashboard'))
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('seo-monitor::seo-monitor.breadcrumb_home') }}</a></li>
                    @endif
                    <li class="breadcrumb-item"><a href="{{ route('admin.seo-monitor.index') }}">{{ __('seo-monitor::seo-monitor.breadcrumb_monitor') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('seo-monitor::seo-monitor.breadcrumb_alerts') }}</li>
                </ol>
            </nav>
        </div>
        <div class="col-md-6 col-sm-12 text-right">
            <a href="{{ route('admin.seo-monitor.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-arrow-right mr-1"></i> بازگشت به داشبورد سئو
            </a>
        </div>
    </div>
</div>
@endsection

@section('content')
@php
    $criticalCount = count(array_filter($alerts, fn($a) => $a->severity()->value === 'critical'));
    $highCount = count(array_filter($alerts, fn($a) => $a->severity()->value === 'high'));
    $mediumCount = count(array_filter($alerts, fn($a) => $a->severity()->value === 'medium'));
    $lowCount = count(array_filter($alerts, fn($a) => $a->severity()->value === 'low'));
@endphp

<div class="row mb-20">
    <div class="col-xl-3 col-md-6 mb-10">
        <div class="card-box pd-15 text-center">
            <div class="font-12 text-secondary mb-1">هشدارهای بحرانی</div>
            <div class="font-24 weight-700 text-danger">{{ $criticalCount }}</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-10">
        <div class="card-box pd-15 text-center">
            <div class="font-12 text-secondary mb-1">اهمیت بالا</div>
            <div class="font-24 weight-700 text-warning">{{ $highCount }}</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-10">
        <div class="card-box pd-15 text-center">
            <div class="font-12 text-secondary mb-1">اهمیت متوسط</div>
            <div class="font-24 weight-700 text-info">{{ $mediumCount }}</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-10">
        <div class="card-box pd-15 text-center">
            <div class="font-12 text-secondary mb-1">اطلاعیه / پایین</div>
            <div class="font-24 weight-700 text-secondary">{{ $lowCount }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card-box mb-30">
            <div class="pd-20 border-bottom d-flex justify-content-between align-items-center">
                <h4 class="text-blue h4 mb-0">فهرست هشدارها ({{ count($alerts) }} مورد)</h4>
            </div>
            <div class="pb-20 pt-0">
                @if(empty($alerts))
                <div class="text-center py-4">
                    <p class="text-success mb-0"><i class="fa fa-check-circle mr-1"></i> هیچ هشداری ثبت نشده است.</p>
                </div>
                @else
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>سطح اهمیت</th>
                                <th>نوع هشدار</th>
                                <th>موجودیت هدف</th>
                                <th>پیام هشدار</th>
                                <th>جزئیات متادیتا</th>
                                <th>زمان ثبت</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($alerts as $alert)
                            @php
                                $modalId = 'alertModal_' . md5($alert->id());
                            @endphp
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
                                        <span class="badge badge-outline-primary">{{ class_basename($alert->seoableType()) }}</span>
                                        <small class="text-muted d-block font-10">#{{ substr($alert->seoableId() ?? '', 0, 8) }}</small>
                                    @else
                                        <span class="text-muted">سیستمی</span>
                                    @endif
                                </td>
                                <td>{{ $alert->message() }}</td>
                                <td>
                                    @if(!empty($alert->metadata()))
                                    <button type="button" class="btn btn-xs btn-outline-info" 
                                            data-toggle="modal" 
                                            data-target="#{{ $modalId }}">
                                        مشاهده جزئیات
                                    </button>
                                    
                                    <!-- Modal -->
                                    <div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog modal-lg" role="document">
                                            <div class="modal-content text-left" dir="ltr">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Alert Payload: {{ $alert->id() }}</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <pre class="bg-dark text-white p-3 border-radius-4" style="max-height: 400px; overflow-y: auto;">{{ json_encode($alert->metadata(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $alert->detectedAt()->format('Y-m-d H:i:s') }}</td>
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
@endsection
