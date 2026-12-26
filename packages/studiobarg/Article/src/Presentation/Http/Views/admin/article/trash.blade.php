@extends('Dashboard::master')

@section('title', 'سطل زباله مقالات')

@section('content')
    @include('article::shared.partials.flash-messages')

    <div class="pd-20 card-box mb-30">
        <h4 class="text-blue h4 mb-3">سطل زباله</h4>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>عنوان</th>
                        <th>تاریخ حذف</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($articles as $article)
                        <tr>
                            <td title="{{ $article->id }}">{{ short_id($article->id) }}</td>
                            <td>{{ $article->title }}</td>
                            <td>{{ $article->deletedAt?->format('Y/m/d H:i') }}</td>
                            <td>
                                <form action="{{ route('admin.articles.restore', $article->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">بازگردانی</button>
                                </form>
                                <form action="{{ route('admin.articles.force-delete', $article->id) }}" method="POST" class="d-inline" onsubmit="return confirm('آیا مطمئن هستید؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">حذف کامل</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">سطل زباله خالی است.</td>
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


