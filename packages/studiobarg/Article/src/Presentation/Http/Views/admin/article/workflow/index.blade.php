@extends('Dashboard::master')

@section('title', 'گردش کار مقالات')

@section('content')
    @include('article::shared.partials.flash-messages')
    <div class="card-box pd-20 mb-30">
        <h4 class="text-blue mb-3">گردش کار و انتشار مقالات</h4>
        <div class="d-flex flex-wrap mb-3">
            <a class="btn btn-outline-secondary mr-2 mb-2" href="{{ route('admin.articles.workflow.index') }}">همه ({{ $counts->sum() }})</a>
            <a class="btn {{ request('live_review') ? 'btn-primary' : 'btn-outline-primary' }} mr-2 mb-2" href="{{ route('admin.articles.workflow.index', ['live_review' => 1]) }}">نسخه‌های جدید در انتظار بررسی ({{ $liveReviewCount }})</a>
            @foreach($labels as $status => $label)
                <a class="btn {{ request('status') === $status ? 'btn-primary' : 'btn-outline-primary' }} mr-2 mb-2" href="{{ route('admin.articles.workflow.index', ['status' => $status]) }}">{{ $label }} ({{ $counts[$status] ?? 0 }})</a>
            @endforeach
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>مقاله</th><th>وضعیت</th><th>آخرین تغییر</th><th>انتشار برنامه‌ریزی‌شده</th><th>عملیات</th></tr></thead>
                <tbody>
                    @forelse($articles as $article)
                        <tr>
                            <td>{{ $article->translationForLocale('fa')?->title ?? 'بدون عنوان فارسی' }}</td>
                            <td>{{ $labels[$article->status] ?? $article->status }}
                                @if($article->live_review_count > 0)
                                    <span class="badge badge-warning">{{ $article->live_review_count }} نسخه جدید در انتظار تأیید</span>
                                @endif
                            </td>
                            <td>{{ $article->updated_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ $article->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.articles.workflow.show', $article->id) }}">بررسی و مدیریت</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">مقاله‌ای یافت نشد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $articles->links() }}
    </div>
@endsection
