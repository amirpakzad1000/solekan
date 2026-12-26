@php($_seoLayout = config('seo.admin_layout') ?: 'Seo::layouts.standalone')
@extends($_seoLayout)

@section('title', __('seo::seo.create_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">ایجاد SEO جدید</h4>
                </div>
                <div class="card-body">
                    @include('Seo::admin.seo._form', [
                        'action' => route(config('seo.route_name_prefix', 'admin.seo.') . 'store'),
                        'method' => 'POST',
                        'seoMeta' => null,
                        'contexts' => $contexts
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


