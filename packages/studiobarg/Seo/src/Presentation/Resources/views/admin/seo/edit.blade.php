@php($_seoLayout = config('seo.admin_layout') ?: 'Seo::layouts.standalone')
@extends($_seoLayout)

@section('title', __('seo::seo.edit_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">ویرایش SEO</h4>
                </div>
                <div class="card-body">
                    @include('Seo::admin.seo._form', [
                        'action' => route(config('seo.route_name_prefix', 'admin.seo.') . 'update', $seoMeta['id']),
                        'method' => 'PUT',
                        'seoMeta' => $seoMeta,
                        'contexts' => $contexts
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


