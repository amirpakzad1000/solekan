@extends('Dashboard::master')

@section('title', 'برچسب‌های مقالات')
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.articles.index') }}">مقالات</a></li>
                        <li class="breadcrumb-item active">برچسب‌ها</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @include('article::shared.partials.flash-messages')

    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">برچسب‌های مقالات</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.articles.tags.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> افزودن برچسب
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.articles.tags.index') }}" class="mb-3">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control" placeholder="جستجو (نام یا slug)..." value="{{ request('q') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary">جستجو</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>نام (FA)</th>
                        <th>Slug</th>
                        <th>ترجمه EN</th>
                        <th>تعداد مقالات</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tags as $tag)
                        <tr>
                            <td>{{ $tag->name }}</td>
                            <td><code>{{ $tag->slug }}</code></td>
                            <td>
                                @if($tag->getTitleForLocale('en'))
                                    <span class="text-success">{{ $tag->getTitleForLocale('en') }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $tag->articles_count }}</td>
                            <td>
                                <a href="{{ route('admin.articles.tags.edit', $tag) }}" class="btn btn-sm btn-outline-primary">ویرایش</a>
                                <form action="{{ route('admin.articles.tags.destroy', $tag) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف این برچسب؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">برچسبی یافت نشد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $tags->links() }}
        </div>
    </div>
@endsection
