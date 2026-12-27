@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ (Route::has(config('service.presentation.dashboard_route', 'admin.dashboard')) ? route(config('service.presentation.dashboard_route', 'admin.dashboard')) : url('/')) }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            سرویس‌ها
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection