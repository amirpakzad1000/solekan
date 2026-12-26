@extends('Dashboard::master')

@section('title', 'گردش کار مقاله')

@section('content')
    @include('article::shared.partials.flash-messages')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <div class="card-box pd-20 mb-30">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <h4 class="text-blue">{{ $article->translationForLocale('fa')?->title ?? 'مقاله' }}</h4>
            <div>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.articles.workflow.index') }}">لیست گردش کار</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.show', $article->id) }}">جزئیات</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.health.show', $article->id) }}">سلامت محتوا</a>
                @if(in_array($article->status, ['draft', 'rejected', 'published'], true))
                    @can('editContent', $article)
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.edit', $article->id) }}">{{ $article->status === 'published' ? 'ویرایش مستقیم (مدیر)' : 'ویرایش محتوا' }}</a>
                    @endcan
                @endif
            </div>
        </div>
        <dl class="row">
            <dt class="col-md-3">وضعیت فعلی</dt><dd class="col-md-9">{{ $labels[$article->status] ?? $article->status }}</dd>
            <dt class="col-md-3">زمان انتشار</dt><dd class="col-md-9">{{ $article->published_at?->format('Y-m-d H:i') ?? '—' }}</dd>
            <dt class="col-md-3">زمان برنامه‌ریزی‌شده</dt><dd class="col-md-9">{{ $article->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</dd>
            <dt class="col-md-3">آخرین تأیید</dt><dd class="col-md-9">{{ $article->approved_at?->format('Y-m-d H:i') ?? '—' }}</dd>
            <dt class="col-md-3">یادداشت بررسی</dt><dd class="col-md-9">{{ $article->internal_note ?: '—' }}</dd>
        </dl>
        @php($actionLabels = ['submit' => 'ارسال برای بررسی', 'publish' => 'تأیید و انتشار', 'schedule' => 'تأیید و زمان‌بندی', 'reject' => 'رد مقاله', 'archive' => 'بایگانی', 'return_to_draft' => 'بازگشت به پیش‌نویس'])
        @foreach($actions as $action)
            <form method="POST" class="border rounded p-3 mb-2" action="{{ route('admin.articles.workflow.transition', $article->id) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="{{ $action }}">
                <div class="form-group">
                    <label for="note-{{ $action }}">یادداشت {{ $action === 'reject' ? '(الزامی)' : '(اختیاری)' }}</label>
                    <textarea id="note-{{ $action }}" name="note" class="form-control" rows="2" maxlength="2000" @if($action === 'reject') required @endif></textarea>
                </div>
                @if($action === 'schedule')
                    <div class="form-group">
                        <label for="scheduled-at">زمان انتشار ({{ config('app.timezone') }})</label>
                        <input id="scheduled-at" name="scheduled_at" type="datetime-local" class="form-control" required>
                    </div>
                @endif
                <button class="btn btn-{{ in_array($action, ['reject', 'archive', 'return_to_draft'], true) ? 'outline-danger' : 'primary' }}" type="submit">{{ $actionLabels[$action] }}</button>
            </form>
        @endforeach
    </div>
    <div class="card-box pd-20 mb-30">
        <h5 class="mb-3">آمادگی ترجمه‌ها</h5>
        @foreach(['fa' => 'فارسی', 'en' => 'انگلیسی'] as $locale => $label)
            @php($translation = $article->translationForLocale($locale))
            <div class="border-bottom py-3">
                <strong>{{ $label }}</strong> — {{ $translation ? (['ready' => 'آماده', 'needs_review' => 'نیازمند بازبینی', 'draft' => 'پیش‌نویس'][$translation->translation_status] ?? $translation->translation_status) : 'ثبت نشده' }}
                @can('update', $article)
                    @if($translation && in_array($article->status, ['draft', 'rejected'], true))
                        <a class="btn btn-sm btn-outline-primary mr-2" href="{{ route('admin.articles.editorial.faqs', [$article->id, $locale]) }}">سوالات متداول</a>
                    @endif
                    @if(isset($liveEdits[$locale]) || (($seoStates[$locale]->public ?? false) && !empty($seoStates[$locale]->selfUrl)))
                        <a class="btn btn-sm btn-primary" href="{{ route('admin.articles.editorial.live', [$article->id, $locale]) }}">
                            {{ isset($liveEdits[$locale]) ? ($liveEdits[$locale]->status === 'pending' ? 'بررسی نسخه جدید' : 'ادامه ویرایش نسخه جدید') : 'ساخت نسخه جدید بدون توقف انتشار' }}
                        </a>
                    @endif
                @endcan
                @if($translation && in_array($article->status, ['draft', 'rejected'], true))
                    @can('update', $article)
                        <form class="form-inline mt-2" method="POST" action="{{ route('admin.articles.workflow.translation', $article->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <select class="form-control mr-2 mb-2" name="translation_status" aria-label="وضعیت ترجمه {{ $label }}">
                                <option value="ready" @selected($translation->translation_status === 'ready')>آماده انتشار</option>
                                <option value="needs_review" @selected($translation->translation_status !== 'ready')>نیازمند بازبینی</option>
                            </select>
                            <button class="btn btn-outline-primary mb-2">ثبت وضعیت</button>
                        </form>
                    @endcan
                @endif
            </div>
        @endforeach
    </div>
    <div class="card-box pd-20 mb-30">
        <h5 class="mb-3">تاریخچه محتوا و گردش کار</h5>
        <p class="text-muted">بازیابی فقط محتوای همان زبان را تغییر می‌دهد؛ نامک، سئو و وضعیت انتشار حفظ می‌شوند.</p>
        @forelse($revisions as $revision)
            <details class="border rounded p-3 mb-2">
                <summary>{{ $revision->change_summary }} — {{ $revision->locale ?? 'گردش کار' }} — {{ $revision->created_at?->format('Y-m-d H:i') }} — {{ $revision->creator?->name ?? 'سیستم / نامشخص' }}</summary>
                @if(($revision->snapshot['kind'] ?? '') === 'translation')
                    <div class="mt-2"><strong>{{ $revision->snapshot['title'] ?? '' }}</strong></div>
                    <p class="text-muted">{{ $revision->snapshot['excerpt'] ?? '' }}</p>
                    <pre class="text-wrap">{{ \Illuminate\Support\Str::limit(strip_tags($revision->snapshot['body_html'] ?? ''), 600) }}</pre>
                    @if($article->status === 'draft')
                        @can('update', $article)
                            <form method="POST" action="{{ route('admin.articles.workflow.restore', [$article->id, $revision->id]) }}" onsubmit="return confirm('محتوای فعلی این زبان با نسخه انتخابی جایگزین شود؟')">
                                @csrf
                                <button class="btn btn-sm btn-outline-warning">بازیابی نسخه</button>
                            </form>
                        @endcan
                    @endif
                @elseif(($revision->snapshot['kind'] ?? '') === 'workflow')
                    <p class="mt-2 mb-0">{{ $labels[$revision->snapshot['from']] ?? $revision->snapshot['from'] }} → {{ $labels[$revision->snapshot['to']] ?? $revision->snapshot['to'] }}</p>
                    <p class="mb-0">{{ $revision->snapshot['note'] ?? '' }}</p>
                @elseif(($revision->snapshot['kind'] ?? '') === 'faq')
                    <p class="mt-2 mb-0">{{ $revision->snapshot['language'] ?? '' }} — {{ count($revision->snapshot['before'] ?? []) }} ← {{ count($revision->snapshot['after'] ?? []) }} سؤال</p>
                @elseif(($revision->snapshot['kind'] ?? '') === 'live_edit')
                    <p class="mt-2 mb-0">{{ $revision->snapshot['language'] ?? '' }} — {{ ['submit' => 'ارسال برای بررسی', 'withdraw' => 'پس گرفتن', 'reject' => 'رد نسخه', 'approve' => 'تأیید و اعمال نسخه', 'discard' => 'حذف پیش‌نویس'][$revision->snapshot['action'] ?? ''] ?? '' }}</p>
                    <p>{{ $revision->snapshot['note'] ?? '' }}</p>
                @endif
            </details>
        @empty
            <p class="text-muted">هنوز نسخه‌ای ثبت نشده است. تاریخچه از اولین ذخیره بعد از این ارتقا ساخته می‌شود.</p>
        @endforelse
        {{ $revisions->links() }}
    </div>
@endsection
