@php
    $adminLayout = config('tag.admin_layout') ?: (view()->exists('Dashboard::master') ? 'Dashboard::master' : (view()->exists('layouts.app') ? 'layouts.app' : 'Tag::admin.layout'));
@endphp
@extends($adminLayout)

@section('title', __('tag::tag.create_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">{{ __('tag::tag.create_title') }}</h4>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @include('Tag::admin._form', [
                        'tag'     => null,
                        'action'  => route((string) config('tag.route_name_prefix', 'admin.') . 'tags.store'),
                        'method'  => 'POST',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
