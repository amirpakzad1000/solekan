@php
    $adminLayout = config('tag.admin_layout') ?: (view()->exists('Dashboard::master') ? 'Dashboard::master' : (view()->exists('layouts.app') ? 'layouts.app' : 'Tag::admin.layout'));
@endphp
@extends($adminLayout)

@section('title', __('tag::tag.title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">{{ __('tag::tag.list_title') }}</h4>
                    <a href="{{ route((string) config('tag.route_name_prefix', 'admin.') . 'tags.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> {{ __('tag::tag.create_button') }}
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($tags->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('tag::tag.name') }}</th>
                                        <th>{{ __('tag::tag.slug') }}</th>
                                        <th>{{ __('tag::tag.created_at') }}</th>
                                        <th>{{ __('tag::tag.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tags as $tag)
                                        <tr>
                                            <td>{{ $tag->name ?? '—' }}</td>
                                            <td>
                                                @if($tag->slug)
                                                    <code>{{ $tag->slug }}</code>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $tag->created_at }}</td>
                                            <td>
                                                <a href="{{ route((string) config('tag.route_name_prefix', 'admin.') . 'tags.edit', $tag->id) }}"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> {{ __('tag::tag.edit') }}
                                                </a>
                                                <form action="{{ route((string) config('tag.route_name_prefix', 'admin.') . 'tags.destroy', $tag->id) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('{{ __('tag::tag.confirm_delete') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i> {{ __('tag::tag.delete') }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($tags instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                            {{ $tags->links('pagination::bootstrap-5') }}
                        @endif
                    @else
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> {{ __('tag::tag.empty') }}
                            <a href="{{ route((string) config('tag.route_name_prefix', 'admin.') . 'tags.create') }}" class="alert-link">{{ __('tag::tag.create_button') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
