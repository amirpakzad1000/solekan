@extends('Dashboard::master')

@section('title', 'مقالات')

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        <li class="breadcrumb-item active" aria-current="page">مقالات</li>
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
                <h4 class="text-blue h4">مقالات</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.articles.workflow.index') }}" class="btn btn-outline-primary mr-2">گردش کار و انتشار</a>
                <a href="{{ route('admin.articles.health.index') }}" class="btn btn-outline-primary mr-2">سلامت محتوا</a>
                <a href="{{ route('admin.articles.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> ایجاد مقاله جدید
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.articles.index') }}" class="mb-3">
            <div class="row">
                <div class="col-md-3">
                    <input type="text" name="q" class="form-control" placeholder="جستجو..." value="{{ request('q') }}">
                </div>
                <div class="col-md-2">
                    <select name="category_ids[]" class="form-control" multiple>
                        <option value="">همه دسته‌بندی‌ها</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ in_array($category->id, request('category_ids', [])) ? 'selected' : '' }}>
                                {{ $category->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="author_ids[]" class="form-control" multiple>
                        <option value="">همه نویسندگان</option>
                        @foreach($authors as $author)
                            <option value="{{ $author->id }}" {{ in_array($author->id, request('author_ids', [])) ? 'selected' : '' }}>
                                {{ $author->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach(\Studiobarg\Article\Application\Services\ArticleLifecycle::LABELS as $status => $label)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">جستجو</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>عنوان</th>
                        <th>دسته‌بندی</th>
                        <th>نویسنده</th>
                        <th>وضعیت</th>
                        <th>بازدید</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($articles as $article)
                        <tr>
                            <td title="{{ $article->id }}">{{ short_id($article->id) }}</td>
                            <td>{{ $article->title }}</td>
                            <td title="{{ $article->categoryId ?? '' }}">{{ short_id($article->categoryId ?? '-') }}</td>
                            <td title="{{ $article->authorId ?? '' }}">{{ short_id($article->authorId ?? '-') }}</td>
                            <td>
                                @include('article::shared.partials.status-badge', ['status' => $article->status])
                            </td>
                            <td>{{ $article->views ?? 0 }}</td>
                            <td>{{ \Carbon\Carbon::parse($article->createdAt)->format('Y/m/d') }}</td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.articles.workflow.show', $article->id) }}">گردش کار</a>
                                @include('article::shared.partials.action-buttons', [
                                    'model' => $article,
                                    'showRoute' => 'admin.articles.show',
                                    'editRoute' => in_array($article->status, ['draft', 'rejected'], true) || ($article->status === 'published' && auth()->user()->can('viewAll', \Studiobarg\Article\Infrastructure\Models\ArticleModel::class)) ? 'admin.articles.edit' : null,
                                    'deleteRoute' => 'admin.articles.destroy',
                                    'routeParam' => 'id'
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">هیچ مقاله‌ای یافت نشد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $articles->links() }}
        </div>
    </div>
@endsection


