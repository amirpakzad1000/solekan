<p class="text-muted small">این راهنما بر اساس مقادیر فعلی فرم است؛ امتیاز رتبه‌بندی گوگل یا تأیید سلامت HTTP لینک‌ها نیست.</p>
@foreach(['fa' => 'فارسی', 'en' => 'انگلیسی'] as $qualityLocale => $qualityLanguage)
    <details class="border rounded p-3 mb-3" @if($loop->first) open @endif
             data-article-quality="{{ $qualityLocale }}"
             data-public-base="{{ config('app.url') }}"
             data-url-template="{{ route('articles.show', ['locale' => $qualityLocale, 'article' => '__article_slug__']) }}">
        <summary class="font-weight-bold">بررسی {{ $qualityLanguage }}</summary>
        <div class="row mt-3 mb-3 small">
            <div class="col-6">واژه‌ها: <strong data-quality-value="words">—</strong></div>
            <div class="col-6">زیرعنوان‌ها: <strong data-quality-value="headings">—</strong></div>
            <div class="col-6">لینک داخلی: <strong data-quality-value="internal">—</strong></div>
            <div class="col-6">نشانی نامعتبر در متن: <strong data-quality-value="invalid">—</strong></div>
        </div>
        @if($qualityLocale === 'en')
            <p class="small">تکمیل ۵ فیلد اصلی ترجمه: <strong data-quality-value="translation">—</strong></p>
        @endif
        <p class="mb-2"><strong data-quality-value="completed">—</strong> مورد تکمیل شده</p>
        <ul class="list-unstyled small mb-3">
            @foreach([
                'title' => 'عنوان مقاله',
                'body' => 'متن قابل خواندن',
                'excerpt' => 'خلاصه مقاله',
                'meta_title' => 'عنوان متا (تا ۶۰ کاراکتر)',
                'meta_description' => 'توضیح متا (تا ۱۶۰ کاراکتر)',
                'structure' => 'بخش‌بندی متن طولانی با زیرعنوان',
                'links' => 'وجود لینک داخلی در متن (در صورت ارتباط واقعی)',
                'faqs' => 'بدون سؤال یا پاسخ ناقص (اختیاری)',
            ] as $qualityKey => $qualityLabel)
                <li class="mb-1"><span data-quality-check="{{ $qualityKey }}" class="text-muted">—</span> {{ $qualityLabel }}</li>
            @endforeach
        </ul>
        <div class="border rounded p-3" dir="{{ $qualityLocale === 'en' ? 'ltr' : 'rtl' }}">
            <small class="text-muted d-block text-break" data-quality-value="preview-url">—</small>
            <div class="h5 text-primary mt-1 text-break" data-quality-value="preview-title">—</div>
            <p class="mb-0 small text-break" data-quality-value="preview-description">—</p>
        </div>
        <small class="text-muted">پیش‌نمایش تقریبی؛ موتور جستجو ممکن است عنوان یا توضیح دیگری نمایش دهد.</small>
        @if($editing)
            <a href="{{ route('admin.articles.health.show', ['article' => $article->id, 'language' => $qualityLocale]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary mt-3 d-block">
                گزارش محتوای ذخیره‌شده و پیشنهادهای لینک داخلی
            </a>
        @endif
    </details>
@endforeach
