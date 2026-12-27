@extends(config('portfolio.presentation.admin_layout', 'portfolio::layouts.standalone'))

@section('title', 'ویرایش نمونه‌کار')

@section('content')
    @include('portfolio::admin.partials.flash-messages')

    @php
        $transFA = $portfolio->translation('fa');
        $transEN = $portfolio->translation('en');
    @endphp

    <div class="portfolio-form-page">
    <form action="{{ route('admin.portfolios.update', $portfolio->id) }}" method="POST"
          enctype="multipart/form-data" id="admin-portfolio-form">
        @csrf
        @method('PUT')

        <div class="row">
            {{-- ستون اصلی --}}
            <div class="col-12 col-lg-8">

                {{-- تب‌های زبان --}}
                <div class="pd-20 card-box mb-30">
                    <h4 class="text-blue h4 mb-4">ویرایش نمونه‌کار</h4>

                    <ul class="nav nav-tabs mb-4" id="langTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-fa" data-toggle="tab" href="#lang-fa" role="tab">
                                🇮🇷 فارسی <span class="text-danger">*</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-en" data-toggle="tab" href="#lang-en" role="tab">
                                🇬🇧 English
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content" id="langTabsContent">

                        {{-- تب فارسی --}}
                        <div class="tab-pane fade show active" id="lang-fa" role="tabpanel">

                            <div class="form-group">
                                <label>عنوان فارسی <span class="text-danger">*</span></label>
                                <input type="text" name="translations[fa][title]" id="title-fa"
                                       data-slug-source="fa" maxlength="255"
                                       class="form-control @error('translations.fa.title') is-invalid @enderror"
                                       value="{{ old('translations.fa.title', $transFA?->title) }}" required>
                                @error('translations.fa.title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>نام مشتری (فارسی)</label>
                                <input type="text" name="translations[fa][client_name]" maxlength="255"
                                       class="form-control @error('translations.fa.client_name') is-invalid @enderror"
                                       value="{{ old('translations.fa.client_name', $transFA?->client_name ?? $portfolio->client_name) }}"
                                       placeholder="مثلاً: استودیو بارگ">
                                @error('translations.fa.client_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>نامک فارسی (اختیاری)</label>
                                <div class="input-group">
                                    <input type="text" name="translations[fa][slug]" id="slug-fa"
                                           data-slug-target="fa" maxlength="255"
                                           class="form-control @error('translations.fa.slug') is-invalid @enderror"
                                           value="{{ old('translations.fa.slug', $portfolio->getSlugForLocale('fa')) }}" dir="ltr">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary"
                                                data-slug-refresh="fa" title="بازتولید خودکار نامک از روی عنوان">
                                            <i class="fa fa-refresh"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">فقط حروف، اعداد و خط تیره</small>
                                @error('translations.fa.slug')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>توضیحات فارسی</label>
                                <textarea name="translations[fa][description]" maxlength="10000"
                                          class="form-control @error('translations.fa.description') is-invalid @enderror"
                                          rows="5">{{ old('translations.fa.description', $transFA?->description) }}</textarea>
                                @error('translations.fa.description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- سئو فارسی --}}
                            <div class="card border mt-3">
                                <div class="card-header bg-light py-2">
                                    <a class="d-flex justify-content-between align-items-center text-dark text-decoration-none"
                                       data-toggle="collapse" href="#seo-fa">
                                        <span><i class="fa fa-search mr-1"></i> تنظیمات سئو فارسی</span>
                                        <i class="fa fa-chevron-down"></i>
                                    </a>
                                </div>
                                <div class="collapse @if($transFA?->meta_title || $transFA?->meta_description) show @endif" id="seo-fa">
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>عنوان متا فارسی</label>
                                            <input type="text" name="translations[fa][meta_title]" maxlength="255"
                                                   class="form-control @error('translations.fa.meta_title') is-invalid @enderror"
                                                   value="{{ old('translations.fa.meta_title', $transFA?->meta_title) }}"
                                                   placeholder="اگر خالی باشد، به‌صورت خودکار تولید می‌شود">
                                            <small class="text-muted" id="fa-meta-title-count">0 / 60 کاراکتر پیشنهادی</small>
                                            @error('translations.fa.meta_title')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>توضیحات متا فارسی</label>
                                            <textarea name="translations[fa][meta_description]" maxlength="500"
                                                      class="form-control @error('translations.fa.meta_description') is-invalid @enderror"
                                                      rows="3"
                                                      placeholder="اگر خالی باشد، به‌صورت خودکار تولید می‌شود">{{ old('translations.fa.meta_description', $transFA?->meta_description) }}</textarea>
                                            <small class="text-muted" id="fa-meta-desc-count">0 / 160 کاراکتر پیشنهادی</small>
                                            @error('translations.fa.meta_description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- تب انگلیسی --}}
                        <div class="tab-pane fade" id="lang-en" role="tabpanel">

                            <div class="form-group">
                                <label>English Title</label>
                                <input type="text" name="translations[en][title]" id="title-en"
                                       data-slug-source="en" maxlength="255"
                                       class="form-control @error('translations.en.title') is-invalid @enderror"
                                       value="{{ old('translations.en.title', $transEN?->title) }}" dir="ltr">
                                @error('translations.en.title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>Client Name (EN)</label>
                                <input type="text" name="translations[en][client_name]" maxlength="255"
                                       class="form-control @error('translations.en.client_name') is-invalid @enderror"
                                       value="{{ old('translations.en.client_name', $transEN?->client_name) }}" dir="ltr"
                                       placeholder="e.g. Studio Barg">
                                @error('translations.en.client_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>English Slug</label>
                                <div class="input-group">
                                    <input type="text" name="translations[en][slug]" id="slug-en"
                                           data-slug-target="en" maxlength="255"
                                           class="form-control @error('translations.en.slug') is-invalid @enderror"
                                           value="{{ old('translations.en.slug', $portfolio->getSlugForLocale('en')) }}" dir="ltr">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary"
                                                data-slug-refresh="en" title="Regenerate slug from title">
                                            <i class="fa fa-refresh"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">Letters, numbers and hyphens only</small>
                                @error('translations.en.slug')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>English Description</label>
                                <textarea name="translations[en][description]" maxlength="10000"
                                          class="form-control @error('translations.en.description') is-invalid @enderror"
                                          rows="5" dir="ltr">{{ old('translations.en.description', $transEN?->description) }}</textarea>
                                @error('translations.en.description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- سئو انگلیسی --}}
                            <div class="card border mt-3">
                                <div class="card-header bg-light py-2">
                                    <a class="d-flex justify-content-between align-items-center text-dark text-decoration-none"
                                       data-toggle="collapse" href="#seo-en">
                                        <span><i class="fa fa-search mr-1"></i> SEO Settings (English)</span>
                                        <i class="fa fa-chevron-down"></i>
                                    </a>
                                </div>
                                <div class="collapse @if($transEN?->meta_title || $transEN?->meta_description) show @endif" id="seo-en">
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Meta Title (EN)</label>
                                            <input type="text" name="translations[en][meta_title]" maxlength="255"
                                                   class="form-control @error('translations.en.meta_title') is-invalid @enderror"
                                                   value="{{ old('translations.en.meta_title', $transEN?->meta_title) }}"
                                                   dir="ltr" placeholder="Auto-generated if empty">
                                            <small class="text-muted" id="en-meta-title-count">0 / 60 chars recommended</small>
                                            @error('translations.en.meta_title')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Meta Description (EN)</label>
                                            <textarea name="translations[en][meta_description]" maxlength="500"
                                                      class="form-control @error('translations.en.meta_description') is-invalid @enderror"
                                                      rows="3" dir="ltr"
                                                      placeholder="Auto-generated if empty">{{ old('translations.en.meta_description', $transEN?->meta_description) }}</textarea>
                                            <small class="text-muted" id="en-meta-desc-count">0 / 160 chars recommended</small>
                                            @error('translations.en.meta_description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>{{-- end tab-content --}}
                </div>

                {{-- اطلاعات پروژه --}}
                <div class="pd-20 card-box mb-30">
                    <h5 class="text-blue h5 mb-4 pb-2 border-bottom">اطلاعات پروژه</h5>

                    <div class="form-group">
                        <label>آدرس پروژه (URL)</label>
                        <input type="url" name="project_url" maxlength="2048"
                               class="form-control @error('project_url') is-invalid @enderror"
                               value="{{ old('project_url', $portfolio->project_url) }}"
                               placeholder="https://" dir="ltr">
                        @error('project_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>تاریخ شروع</label>
                                <input type="date" name="start_date"
                                       class="form-control @error('start_date') is-invalid @enderror"
                                       value="{{ old('start_date', $portfolio->start_date?->format('Y-m-d')) }}">
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>تاریخ پایان</label>
                                <input type="date" name="end_date"
                                       class="form-control @error('end_date') is-invalid @enderror"
                                       value="{{ old('end_date', $portfolio->end_date?->format('Y-m-d')) }}">
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- دکمه‌ها --}}
                <div class="pd-20 card-box mb-30">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save mr-1"></i> ذخیره تغییرات
                    </button>
                    <a href="{{ route('admin.portfolios.index') }}" class="btn btn-secondary mr-2">انصراف</a>
                </div>
            </div>

            {{-- سایدبار --}}
            <div class="col-12 col-lg-4">

                {{-- وضعیت --}}
                <div class="pd-20 card-box mb-30">
                    <h5 class="text-blue h5 mb-4 pb-2 border-bottom">تنظیمات انتشار</h5>
                    @php $currentStatus = old('status', $portfolio->status ? 'active' : 'inactive'); @endphp
                    <div class="form-group mb-0">
                        <label>وضعیت <span class="text-danger">*</span></label>
                        <select name="status" class="form-control @error('status') is-invalid @enderror" required>
                            <option value="active"   {{ $currentStatus == 'active'   ? 'selected' : '' }}>فعال</option>
                            <option value="inactive" {{ $currentStatus == 'inactive' ? 'selected' : '' }}>غیرفعال</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- دسته‌بندی --}}
                <div class="pd-20 card-box mb-30">
                    <h5 class="text-blue h5 mb-4 pb-2 border-bottom">دسته‌بندی نمونه‌کار</h5>
                    @php $currentCategoryId = old('category_id', $portfolio->category_id); @endphp
                    <div class="form-group mb-0">
                        <label>انتخاب دسته‌بندی</label>
                        <select name="category_id" class="form-control @error('category_id') is-invalid @enderror">
                            <option value="">-- بدون دسته‌بندی --</option>
                            @foreach($categories ?? [] as $category)
                                <option value="{{ $category->id }}" {{ $currentCategoryId == $category->id ? 'selected' : '' }}>
                                    {{ $category->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- خدمات مرتبط --}}
                <div class="pd-20 card-box mb-30">
                    <h5 class="text-blue h5 mb-4 pb-2 border-bottom">خدمات مرتبط</h5>
                    @php $selectedServiceIds = old('service_ids', (\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled() ? $portfolio->services : collect())->pluck('id')->toArray()); @endphp
                    <div style="max-height: 250px; overflow-y: auto; border: 1px solid #e4e6ef; border-radius: 4px; padding: 10px;">
                        @forelse($services as $service)
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input"
                                       id="service-{{ $service->id }}" name="service_ids[]"
                                       value="{{ $service->id }}"
                                       {{ in_array($service->id, $selectedServiceIds) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="service-{{ $service->id }}">
                                    {{ $service->title }}
                                </label>
                            </div>
                        @empty
                            <p class="text-muted mb-0 small">هیچ خدماتی ثبت نشده است.</p>
                        @endforelse
                    </div>
                </div>

                {{-- رسانه‌ها --}}
                <div class="pd-20 card-box mb-30">
                    <h5 class="text-blue h5 mb-4 pb-2 border-bottom">رسانه‌ها</h5>

                    {{-- تصویر بزرگ --}}
                    @php
                        $largeMedia = $portfolio->getFirstMedia('featured_image_large');
                        $largUrl = $portfolio->getFirstMediaUrl('featured_image_large','featured_large') ?: $portfolio->getFirstMediaUrl('featured_image_large');
                    @endphp
                    <div class="form-group">
                        <x-media-selector
                            name="featured_image_large_id"
                            label="تصویر شاخص بزرگ"
                            collection="featured_image_large"
                            button-text="انتخاب تصویر شاخص بزرگ"
                            :value="old('featured_image_large_id', $largeMedia?->id)"
                            :preview-url="old('featured_image_large_id') ? null : $largUrl"
                        />
                        <small class="text-muted d-block mt-1">ابعاد پیشنهادی: 850×500px</small>
                        @error('featured_image_large_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- تصویر کوچک --}}
                    @php
                        $smallMedia = $portfolio->getFirstMedia('featured_image_small');
                        $smallUrl = $portfolio->getFirstMediaUrl('featured_image_small','featured_small') ?: $portfolio->getFirstMediaUrl('featured_image_small');
                    @endphp
                    <div class="form-group">
                        <x-media-selector
                            name="featured_image_small_id"
                            label="تصویر شاخص کوچک"
                            collection="featured_image_small"
                            button-text="انتخاب تصویر شاخص کوچک"
                            :value="old('featured_image_small_id', $smallMedia?->id)"
                            :preview-url="old('featured_image_small_id') ? null : $smallUrl"
                        />
                        <small class="text-muted d-block mt-1">ابعاد پیشنهادی: 410×500px</small>
                        @error('featured_image_small_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- گالری --}}
                    @php
                        $galleryMedia = $portfolio->getMedia('gallery');
                        $galleryIds = $galleryMedia->pluck('id')->map(fn($id) => (string) $id)->toArray();
                        $galleryPreviews = $galleryMedia->map(fn($m) => [
                            'id'   => (string) $m->id,
                            'url'  => $m->getUrl('thumb') ?: $m->getUrl(),
                            'name' => $m->name,
                        ])->toArray();
                    @endphp
                    <div class="form-group">
                        <x-media-selector
                            name="gallery_ids"
                            label="گالری تصاویر"
                            collection="gallery"
                            button-text="انتخاب تصاویر گالری"
                            :multiple="true"
                            :max="20"
                            :values="old('gallery_ids', $galleryIds)"
                            :previews="$galleryPreviews"
                        />
                        <small class="text-muted d-block mt-1">حداکثر 20 تصویر</small>
                        @error('gallery_ids')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- اسناد --}}
                    <div class="form-group mb-0">
                        <label>اسناد</label>
                        @php $docsMedia = $portfolio->getMedia('documents'); @endphp
                        @if($docsMedia->isNotEmpty())
                            <ul class="list-unstyled mb-2 small">
                                @foreach($docsMedia as $d)
                                    <li>
                                        <i class="fa fa-file-pdf-o text-danger"></i>
                                        <a href="{{ $d->getUrl() }}" target="_blank">{{ $d->name }}</a>
                                        <span class="text-muted">({{ number_format($d->size/1024,1) }} KB)</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <input type="file" name="documents[]"
                               class="form-control @error('documents') is-invalid @enderror"
                               accept=".pdf,.doc,.docx" multiple>
                        <small class="text-muted">pdf، doc، docx — هر کدام max 10MB</small>
                        @error('documents')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

            </div>
        </div>
    </form>

    {{-- بخش‌های نمونه‌کار --}}
    @include('portfolio::admin.sections._list', ['portfolio' => $portfolio])
    </div>
@endsection

@push('style')
<style>
.portfolio-form-page .card-box { box-shadow: 0 0 28px rgba(0,0,0,.08); border-radius: 5px; }
.nav-tabs .nav-link.active { font-weight: 600; }
</style>
@include('portfolio::admin.sections._styles')
@endpush

@push('js')
@include('article::admin.article.partials.slug-generator-script')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Dynamic Multi-Locale Auto Slug Generator
    new ArticleAutoSlug();

    // Character counters
    setupCounter('input[name="translations[fa][meta_title]"]',         '#fa-meta-title-count', 60,  'fa');
    setupCounter('textarea[name="translations[fa][meta_description]"]','#fa-meta-desc-count',  160, 'fa');
    setupCounter('input[name="translations[en][meta_title]"]',         '#en-meta-title-count', 60,  'en');
    setupCounter('textarea[name="translations[en][meta_description]"]','#en-meta-desc-count',  160, 'en');

    // Activate EN tab if it has errors
    @if($errors->hasAny(['translations.en.title','translations.en.slug','translations.en.description','translations.en.meta_title','translations.en.meta_description']))
        document.getElementById('tab-en').click();
    @endif

    function setupCounter(inputSel, counterSel, recommended, lang) {
        const el  = document.querySelector(inputSel);
        const cnt = document.querySelector(counterSel);
        if (!el || !cnt) return;
        const suffix = lang === 'en' ? ' chars recommended' : ' کاراکتر پیشنهادی';
        const update = () => {
            const len = el.value.length;
            cnt.textContent = len + ' / ' + recommended + suffix;
            cnt.className   = 'text-' + (len > recommended ? 'danger' : 'muted');
        };
        el.addEventListener('input', update);
        update();
    }
});
</script>
@endpush

@include('portfolio::admin.sections._scripts', ['insidePush' => false])
