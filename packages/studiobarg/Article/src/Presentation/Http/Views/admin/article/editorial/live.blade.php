@extends('Dashboard::master')

@section('title', 'نسخه جدید مقاله')

@section('content')
    @include('article::shared.partials.flash-messages')
    @include('article::admin.article.partials.recovery-confirmation')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="card-box pd-20 mb-30">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <h4 class="text-blue">نسخه جدید — {{ $locale === 'fa' ? 'فارسی' : 'English' }}</h4>
            <a href="{{ route('admin.articles.workflow.show', $article->id) }}" class="btn btn-sm btn-outline-secondary">بازگشت به گردش کار</a>
        </div>
        <p class="mb-2"><strong>وضعیت نسخه:</strong> {{ $edit?->status === 'pending' ? 'در انتظار بررسی مدیر' : ($edit ? 'پیش‌نویس' : 'هنوز ایجاد نشده') }}</p>
        <p class="text-muted">تا زمان تأیید مدیر، نسخه عمومی مقاله و نشانی آن تغییر نمی‌کنند. این فرم فقط محتوا و FAQ همان زبان را تغییر می‌دهد.</p>
        @if($conflict)
            <div class="alert alert-warning">نسخه عمومی تغییر کرده یا دیگر منتشر نیست. برای جلوگیری از بازنویسی تغییرات دیگران، اعمال این نسخه متوقف شده است. محتوا را بررسی کنید؛ سپس در صورت نیاز نسخه را لغو و نسخه جدیدی ایجاد کنید.</div>
        @endif
        @if($edit?->review_note)
            <div class="alert alert-info">یادداشت بررسی: {{ $edit->review_note }}</div>
        @endif

        @if($available && !$conflict && $edit?->status !== 'pending')
            @php
                $recoveryKey = \Studiobarg\Article\Presentation\Support\ArticleEditorRecovery::key(
                    (string) auth()->id(), 'live:' . $article->id . ':' . $locale
                );
                $recoveryRevision = hash('sha256', $sourceHash . '|' . ($edit?->id ?? '') . '|' . ($edit?->version ?? 0));
                $reuseOld = (string) old('version', $edit?->version ?? 0) === (string) ($edit?->version ?? 0)
                    && (string) old('edit_id', $edit?->id) === (string) ($edit?->id)
                    && old('source_hash', $sourceHash) === $sourceHash;
            @endphp
            @if(!$reuseOld)
                <div class="alert alert-warning">فرم قبلی قدیمی بود؛ نسخه ذخیره‌شده دوباره بارگذاری شد.</div>
            @endif
            <form method="POST" action="{{ route('admin.articles.editorial.live.save', [$article->id, $locale]) }}" id="admin-article-form" data-recovery-key="{{ $recoveryKey }}" data-recovery-revision="{{ $recoveryRevision }}" data-recovery-retry="{{ $reuseOld && session()->hasOldInput() ? '1' : '0' }}">
                @csrf
                @method('PUT')
                @include('article::admin.article.partials.editor-recovery')
                <input type="hidden" name="version" value="{{ $edit?->version ?? 0 }}">
                <input type="hidden" name="edit_id" value="{{ $edit?->id }}">
                <input type="hidden" name="source_hash" value="{{ $sourceHash }}">
                <div class="form-group">
                    <label for="staged-title">عنوان مقاله</label>
                    <input id="staged-title" name="title" class="form-control" maxlength="255" value="{{ $reuseOld ? old('title', $snapshot['title'] ?? '') : ($snapshot['title'] ?? '') }}" required>
                </div>
                <div class="form-group">
                    <label for="staged-excerpt">خلاصه مقاله</label>
                    <textarea id="staged-excerpt" name="excerpt" class="form-control" rows="3" maxlength="1000">{{ $reuseOld ? old('excerpt', $snapshot['excerpt'] ?? '') : ($snapshot['excerpt'] ?? '') }}</textarea>
                </div>
                @php
                    $deltaId = $locale === 'fa' ? 'article-body-delta' : 'article-body-delta-en';
                    $bodyId = $locale === 'fa' ? 'article-body' : 'article-body-html-en';
                    $hostId = $locale === 'fa' ? 'article-body-editor' : 'article-body-en-editor';
                    $counterId = $locale === 'fa' ? 'article-body-char-counter' : 'article-body-en-char-counter';
                    $storedDelta = isset($snapshot['body_delta']) ? json_encode($snapshot['body_delta'], JSON_UNESCAPED_UNICODE) : '';
                    $deltaValue = $reuseOld ? old('body_delta', $storedDelta) : $storedDelta;
                @endphp
                <div class="form-group">
                    <label>محتوای نسخه جدید</label>
                    <textarea name="body" id="{{ $bodyId }}" class="form-control d-none">{{ $reuseOld ? old('body', $snapshot['body_html'] ?? '') : ($snapshot['body_html'] ?? '') }}</textarea>
                    <input type="hidden" name="body_delta" id="{{ $deltaId }}" value="{{ $deltaValue }}">
                    <div id="{{ $hostId }}" data-media-upload-url="{{ route('admin.media.upload.store') }}" class="border rounded"></div>
                    <small class="text-muted">تعداد حروف: <span id="{{ $counterId }}">0</span></small>
                </div>
                @include('article::admin.article.editorial.partials.faqs', ['faqItems' => $snapshot['faqs'] ?? [], 'useOldFaqs' => $reuseOld])
                <button class="btn btn-primary mt-3" type="submit">ذخیره پیش‌نویس نسخه جدید</button>
            </form>
            <div class="d-none" aria-hidden="true">
                <x-media-selector id="editor_media_picker" name="editor_media_picker_noop" collection="articles" :multiple="true" />
            </div>
        @endif
    </div>

    @if($edit)
        <div class="row">
            @foreach(['نسخه عمومی فعلی' => $current, 'پیش‌نمایش نسخه ذخیره‌شده' => $snapshot] as $label => $content)
                <div class="col-lg-6">
                    <div class="card-box pd-20 mb-30">
                        <h5 class="mb-3">{{ $label }}</h5>
                        <h6>{{ $content['title'] ?? '—' }}</h6>
                        <p>{{ $content['excerpt'] ?? '' }}</p>
                        <details class="border rounded p-3 mb-2">
                            <summary>مشاهده متن</summary>
                            <div class="article-body-content mt-2">{!! app(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class)->render($content['body_html'] ?? null, $content['body_delta'] ?? null, $locale) !!}</div>
                        </details>
                        @foreach($content['faqs'] ?? [] as $faq)
                            <details class="border rounded p-2 mb-2">
                                <summary>{{ $faq['question'] }}</summary>
                                <p>{{ $faq['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card-box pd-20 mb-30">
            <h5 class="mb-3">عملیات روی نسخه ذخیره‌شده</h5>
            @php
                $mayPublish = auth()->user()->can('publish', $article);
                $operations = $edit->status === 'pending'
                    ? (['withdraw' => 'پس گرفتن درخواست بررسی'] + ($mayPublish ? (['reject' => 'رد و بازگشت برای اصلاح'] + (!$conflict && $available ? ['approve' => 'تأیید و جایگزینی نسخه عمومی'] : [])) : []))
                    : (['discard' => 'حذف پیش‌نویس نسخه جدید'] + (!$conflict && $available ? ['submit' => 'ارسال نسخه ذخیره‌شده برای بررسی'] : []));
            @endphp
            @foreach($operations as $action => $label)
                <form method="POST" class="border rounded p-3 mb-2" action="{{ route('admin.articles.editorial.live.transition', [$article->id, $locale]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="edit_id" value="{{ $edit->id }}">
                    <input type="hidden" name="version" value="{{ $edit->version }}">
                    <input type="hidden" name="action" value="{{ $action }}">
                    @if(in_array($action, ['approve', 'reject'], true))
                        <div class="form-group">
                            <label>یادداشت بررسی {{ $action === 'reject' ? '(الزامی)' : '(اختیاری)' }}</label>
                            <textarea name="note" class="form-control" rows="2" maxlength="2000" @if($action === 'reject') required @endif></textarea>
                        </div>
                    @endif
                    <button class="btn {{ in_array($action, ['reject', 'discard'], true) ? 'btn-outline-danger' : 'btn-primary' }}" type="submit" @if(in_array($action, ['discard', 'approve'], true)) onclick="return confirm('از انجام این عملیات مطمئن هستید؟');" @endif>{{ $label }}</button>
                </form>
            @endforeach
        </div>
    @endif
@endsection

@if($available && !$conflict && $edit?->status !== 'pending')
    @push('style')
        @include('article::admin.article.partials.article-form-styles')
    @endpush
    @push('js')
        @vite(['resources/js/editors/article-editorjs.js', 'resources/css/editorjs-article.css'])
    @endpush
@endif
