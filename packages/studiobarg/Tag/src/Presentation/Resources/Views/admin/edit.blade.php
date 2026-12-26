@php
    $adminLayout = config('tag.admin_layout') ?: (view()->exists('Dashboard::master') ? 'Dashboard::master' : (view()->exists('layouts.app') ? 'layouts.app' : 'Tag::admin.layout'));
    $faName = $tag->getName('fa', false);
    $enName = $tag->getName('en', false);
    $displayTitle = ($faName && $enName) ? "{$faName} ({$enName})" : ($faName ?: ($enName ?: $tag->getId()));
@endphp
@extends($adminLayout)

@section('title', __('tag::tag.edit_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">
                        {{ __('tag::tag.edit_title') }}: {{ $displayTitle }}
                    </h4>
                </div>
                <div class="card-body">
                    @include('Tag::admin._form', [
                        'tag'      => $tag,
                        'action'   => route((string) config('tag.route_name_prefix', 'admin.') . 'tags.update', $tag->getId()),
                        'method'   => 'PUT',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
