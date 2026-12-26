@extends('Dashboard::master')

@section('title', 'سلامت محتوای مقالات')

@section('content')
    @php
        $statusLabels = [
            'draft' => 'پیش‌نویس', 'pending' => 'در انتظار تأیید', 'scheduled' => 'زمان‌بندی شده',
            'published' => 'منتشر شده', 'archived' => 'آرشیو', 'rejected' => 'رد شده',
        ];
    @endphp
    <div class="pd-20 card-box mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h4 class="text-blue h4 mb-2">سلامت محتوای مقالات</h4>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary btn-sm mb-2">لیست مقالات</a>
        </div>
        <p class="text-muted mb-3">گزارش بر اساس محتوای ذخیره‌شده هر زبان است. امتیاز از یک چک‌لیست تحریریه به دست می‌آید، نه امتیاز گوگل. موعد بازبینی فعلی: {{ $reviewAfterDays }} روز پس از آخرین تغییر محتوا.</p>
        <form action="{{ route('admin.articles.health.index') }}" method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-3 form-group">
                    <label for="health-q">عنوان مقاله</label>
                    <input type="search" class="form-control" id="health-q" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="جستجو در زبان انتخابی">
                </div>
                <div class="col-md-2 form-group">
                    <label for="health-language">زبان</label>
                    <select class="form-control" id="health-language" name="language">
                        <option value="fa" @selected($locale === 'fa')>فارسی</option>
                        <option value="en" @selected($locale === 'en')>English</option>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label for="health-status">وضعیت مقاله</label>
                    <select class="form-control" id="health-status" name="status">
                        <option value="">همه</option>
                        @foreach($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label for="health-translation">ترجمه</label>
                    <select class="form-control" id="health-translation" name="translation">
                        <option value="">همه</option>
                        @foreach(['ready' => 'آماده', 'review' => 'نیازمند تأیید', 'missing' => 'مفقود'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['translation'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label for="health-review">بازبینی</label>
                    <select class="form-control" id="health-review" name="review">
                        <option value="">همه</option>
                        <option value="due" @selected(($filters['review'] ?? '') === 'due')>موعد بازبینی رسیده</option>
                    </select>
                </div>
                <div class="col-md-1 form-group d-flex align-items-end">
                    <button class="btn btn-primary" type="submit">اعمال</button>
                </div>
            </div>
        </form>
        <p class="text-muted mb-3">{{ $articles->total() }} مقاله مطابق فیلترها</p>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>مقاله</th>
                        <th>وضعیت</th>
                        <th>ترجمه</th>
                        <th>چک‌لیست</th>
                        <th>وضعیت Sitemap</th>
                        <th>تغییر محتوا</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($articles as $article)
                        @php($report = $reports[$article->id])
                        <tr>
                            <td>
                                @if($report->title !== '')
                                    <span dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">{{ $report->title }}</span>
                                @else
                                    <strong>ترجمه موجود نیست</strong>
                                    <small class="d-block text-muted">{{ $article->translationForLocale('fa')?->title ?: short_id($article->id) }}</small>
                                @endif
                            </td>
                            <td>{{ $statusLabels[$article->status] ?? $article->status }}</td>
                            <td>
                                @if($report->translationStatus === 'ready')
                                    <span class="badge badge-success">آماده</span>
                                @elseif($report->translationStatus === 'missing')
                                    <span class="badge badge-secondary">مفقود</span>
                                @else
                                    <span class="badge badge-warning">نیازمند تأیید</span>
                                @endif
                            </td>
                            <td>
                                @if($report->score !== null)
                                    <strong dir="ltr">{{ $report->score }}/100</strong>
                                    <small class="d-block text-muted">{{ $report->body->words }} واژه (تقریبی)</small>
                                @else
                                    <span class="badge badge-warning">تحلیل ناموجود</span>
                                @endif
                            </td>
                            <td>
                                @if($report->seo?->shouldIncludeInSitemap())
                                    <span class="badge badge-success">واجد شرایط</span>
                                @else
                                    <span class="badge badge-secondary">خارج از نقشه</span>
                                @endif
                            </td>
                            <td>
                                @if($report->lastModified)
                                    <time datetime="{{ $report->lastModified }}" dir="ltr">{{ substr($report->lastModified, 0, 10) }}</time>
                                @else
                                    —
                                @endif
                                @if($report->reviewDue)
                                    <span class="badge badge-warning d-block">موعد بازبینی</span>
                                @endif
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.articles.health.show', ['article' => $article->id, 'language' => $locale]) }}">بررسی</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">مقاله‌ای مطابق فیلترهای انتخابی پیدا نشد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $articles->links() }}
    </div>
@endsection
