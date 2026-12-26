@php($_seoLayout = config('seo.admin_layout') ?: 'Seo::layouts.standalone')
@extends($_seoLayout)

@section('title', __('seo::seo.title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">لیست SEO Meta</h4>
                    <a href="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> ایجاد SEO جدید
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form method="GET" action="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'index') }}" class="mb-3">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <select name="context" class="form-control">
                                    <option value="">همه Context ها</option>
                                    @foreach($contexts as $context)
                                        <option value="{{ $context->value }}" {{ request('context') === $context->value ? 'selected' : '' }}>
                                            {{ $context->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="is_active" class="form-control">
                                    <option value="">همه وضعیت‌ها</option>
                                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>فعال</option>
                                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>غیرفعال</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control" placeholder="جستجو در Slug یا Title..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">فیلتر</button>
                            </div>
                        </div>
                    </form>

                    @if($seoMetas->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Context</th>
                                        <th>Slug</th>
                                        <th>Meta Title</th>
                                        <th>Indexable</th>
                                        <th>وضعیت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($seoMetas as $seoMeta)
                                        <tr>
                                            <td><span class="badge bg-info">{{ $seoMeta->context }}</span></td>
                                            <td><code>{{ $seoMeta->slug }}</code></td>
                                            <td>{{ Str::limit($seoMeta->meta_title ?? '-', 50) }}</td>
                                            <td>
                                                @if($seoMeta->is_active && !str_contains($seoMeta->robots ?? '', 'noindex'))
                                                    <span class="badge bg-success">بله</span>
                                                @else
                                                    <span class="badge bg-danger">خیر</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($seoMeta->is_active)
                                                    <span class="badge bg-success">فعال</span>
                                                @else
                                                    <span class="badge bg-danger">غیرفعال</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'edit', $seoMeta->id) }}"
                                                       class="btn btn-outline-primary" title="ویرایش">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'destroy', $seoMeta->id) }}"
                                                          method="POST"
                                                          class="d-inline"
                                                          onsubmit="return confirm('آیا از حذف این SEO اطمینان دارید؟');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger" title="حذف">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $seoMetas->links() }}
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> هیچ SEO Meta ای یافت نشد.
                            <a href="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'create') }}" class="alert-link">ایجاد SEO جدید</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


