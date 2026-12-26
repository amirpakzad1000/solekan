@php
    $article = $article ?? null;
    $editing = $article !== null;
    $recoveryScope = $editing ? 'edit:' . $article->id : 'create';
    $translationFa = $translationFa ?? null;
    $translationEn = $translationEn ?? null;
    $seoFa = $seoFa ?? null;
    $seoEn = $seoEn ?? null;
    $recoveryKey = \Studiobarg\Article\Presentation\Support\ArticleEditorRecovery::key((string) auth()->id(), $recoveryScope);
    $recoveryRevision = $editing ? hash('sha256', implode('|', [
        (string) $article->updated_at, (string) $translationFa?->updated_at,
        (string) $translationEn?->updated_at, (string) $article->status,
    ])) : 'new';
    $hasErrors = static fn (array $prefixes): bool => collect($errors->keys())->contains(
        static fn (string $key): bool => collect($prefixes)->contains(
            static fn (string $prefix): bool => $key === $prefix || str_starts_with($key, $prefix . '.')
        )
    );
@endphp
@include('article::shared.partials.flash-messages')
<div class="article-form-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h4 class="text-blue h4 mb-2">{{ $editing ? 'ویرایش مقاله' : 'ایجاد مقاله جدید' }}</h4>
        @if($editing)
            <a href="{{ route('admin.articles.health.show', ['article' => $article->id]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary mb-2">بررسی سلامت محتوا</a>
        @endif
    </div>
    @if($editing && $article->status === 'published')
        <div class="alert alert-warning">این فرم مستقیماً محتوای عمومی و سوالات متداول را تغییر می‌دهد. برای ویرایش بدون انتشار فوری، از «نسخه جدید» در گردش کار استفاده کنید.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>لطفاً موارد زیر را اصلاح کنید:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
    <form action="{{ $editing ? route('admin.articles.update', $article->id) : route('admin.articles.store') }}" method="POST" enctype="multipart/form-data" id="admin-article-form" data-recovery-key="{{ $recoveryKey }}" data-recovery-revision="{{ $recoveryRevision }}" data-recovery-retry="{{ session()->hasOldInput() ? '1' : '0' }}">
        @csrf
        @if($editing) @method('PUT') @endif
        @include('article::admin.article.partials.editor-recovery')
        <div class="article-create-layout row">
            <div class="article-create-main col-12 col-lg-8">
                <details class="article-editor-accordion card-box mb-3" open>
                    <summary>محتوای فارسی <span class="text-muted small">الزامی</span></summary>
                    <div class="article-editor-section">
                        @include('article::admin.article.partials.editor-content', ['locale' => 'fa', 'translation' => $translationFa, 'slug' => $article?->slug_fa ?? $translationFa?->slug])
                    </div>
                </details>
                <details id="article-en-translation" class="article-editor-accordion card-box mb-3" @if($hasErrors(['title_en', 'slug_en', 'excerpt_en', 'body_html_en', 'body_delta_en', 'translations.en'])) open @endif>
                    <summary>محتوای انگلیسی <span class="text-muted small">اختیاری</span></summary>
                    <div class="article-editor-section">
                        @include('article::admin.article.partials.editor-content', ['locale' => 'en', 'translation' => $translationEn, 'slug' => $article?->slug_en ?? $translationEn?->slug])
                    </div>
                </details>
                <details id="article-faqs" class="article-editor-accordion card-box mb-3" @if($hasErrors(['faqs', 'faq_present']) || ($hasErrors(['title_en']) && old('faq_present.en'))) open @endif>
                    <summary>سوالات متداول <span class="text-muted small">فارسی و انگلیسی</span></summary>
                    <div class="article-editor-section">
                        @foreach(['fa' => 'فارسی', 'en' => 'انگلیسی'] as $faqLocale => $faqLanguage)
                            <div class="{{ $loop->first ? 'mb-4 pb-4 border-bottom' : '' }}">
                                @include('article::admin.article.editorial.partials.faqs', ['faqLocale' => $faqLocale, 'faqLanguage' => $faqLanguage, 'faqItems' => $faqItemsByLocale[$faqLocale] ?? []])
                            </div>
                        @endforeach
                    </div>
                </details>
                <details class="article-editor-accordion card-box mb-3" @if($hasErrors(['seo_meta_title', 'seo_meta_description', 'seo_robots', 'seo_canonical_url', 'seo_title_en', 'seo_description_en', 'seo_canonical_url_en', 'seo_robots_en'])) open @endif>
                    <summary>سئو و نمایش در موتورهای جستجو</summary>
                    <div class="article-editor-section">
                        @include('article::admin.article.partials.seo-fields', ['article' => $article, 'seoFa' => $seoFa, 'translationFa' => $translationFa])
                        <h5 class="mb-3">تنظیمات سئو انگلیسی</h5>
                        @include('article::admin.article.partials.seo-fields-en')
                    </div>
                </details>
                <details class="article-editor-accordion card-box mb-3">
                    <summary>کیفیت محتوا و پیش‌نمایش جستجو</summary>
                    <div class="article-editor-section">
                        @include('article::admin.article.partials.editor-quality')
                    </div>
                </details>
                <details class="article-editor-accordion card-box mb-3" @if($hasErrors(['tags', 'tags_en', 'related_service_ids', 'related_portfolio_ids', 'related_content_present'])) open @endif>
                    <summary>برچسب‌ها و محتوای مرتبط</summary>
                    <div class="article-editor-section">
                        @include('article::admin.article.partials.tags-field')
                        @include('article::admin.article.partials.content-links')
                    </div>
                </details>
            </div>
            @include('article::admin.article.partials.editor-sidebar')
        </div>
    </form>

    {{-- Preserve the dedicated media picker used by Editor.js image, gallery and two-column blocks. --}}
    <div class="d-none" aria-hidden="true">
        <x-media-selector id="editor_media_picker" name="editor_media_picker_noop" collection="articles" :multiple="true" />
    </div>
</div>

@push('style')
    @include('article::admin.article.partials.article-form-styles')
@endpush
@push('js')
    <script src="{{ asset('assets/js/seo-fields.js') }}"></script>
    @vite(['resources/js/editors/article-editorjs.js', 'resources/css/editorjs-article.css'])
    @include('article::admin.article.partials.slug-generator-script')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('admin-article-form');
        if (!form) return;
        // Reveal nested sections before the browser focuses an invalid input.
        form.addEventListener('invalid', function (event) {
            for (let parent = event.target.parentElement; parent && parent !== form; parent = parent.parentElement) {
                if (parent.tagName === 'DETAILS') parent.open = true;
            }
        }, true);
        // Keep Editor.js and other existing widgets sized correctly after opening a hidden panel.
        form.querySelectorAll('.article-editor-accordion').forEach(function (section) {
            section.addEventListener('toggle', function () {
                if (section.open) window.dispatchEvent(new Event('resize'));
            });
        });
    });
    </script>
@endpush
