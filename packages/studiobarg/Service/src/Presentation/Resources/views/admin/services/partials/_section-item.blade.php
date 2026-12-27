@php

    $i = $index;

    $presentation = \Studiobarg\Service\Presentation\Support\ServiceSectionPresentation::class;
    $editorState = \Studiobarg\Service\Presentation\Support\ServiceSectionEditorState::class;
    $submittedSection = $submittedSection ?? null;
    $restoring = is_array($submittedSection);
    $storedType = $restoring ? $editorState::text($submittedSection['type'] ?? null, 'text') : ($section->type ?? 'text');
    $type = $presentation::type($storedType);
    $legacyAlias = in_array($storedType, ['hero', 'text_image', 'features_grid', 'process_steps', 'accordion', 'custom_html'], true);
    $unknownType = $storedType !== $type && !$legacyAlias;
    $faTranslation = $restoring ? $editorState::translation($submittedSection, 'fa') : $section?->translations->firstWhere('locale', 'fa');
    $enTranslation = $restoring ? $editorState::translation($submittedSection, 'en') : $section?->translations->firstWhere('locale', 'en');

    $order = $restoring ? max(0, (int) $editorState::text($submittedSection['order'] ?? null, '0')) : ($section->order ?? 0);

    $isActive = $restoring ? in_array($submittedSection['is_active'] ?? null, ['1', 1, true], true) : ($section ? $section->is_active : true);

    $faTitle = $faTranslation?->title ?? '';

    $faSubtitle = $faTranslation?->subtitle ?? '';

    $faDesc = $faTranslation?->description ?? '';

    $enTitle = $enTranslation?->title ?? '';

    $enSubtitle = $enTranslation?->subtitle ?? '';

    $enDesc = $enTranslation?->description ?? '';

    $videoUrl = $restoring ? $editorState::text($submittedSection['video_url'] ?? null) : ($section->direct_video_url ?? '');

    $settings = $restoring ? $editorState::settings($submittedSection['settings'] ?? []) : $section?->settings;

    if (is_string($settings)) {

        $settings = json_decode($settings, true) ?? [];

    }

    $settings = is_array($settings) ? $settings : [];
    $textLayout = $presentation::textLayout($settings, $storedType);
    $featureLayout = $presentation::featureLayout($settings, $storedType);
    $portfolioLimit = $presentation::portfolioLimit($settings);
    $statistics = is_array($settings['statistics'] ?? null) ? array_values($settings['statistics']) : [];
    $testimonials = is_array($settings['testimonials'] ?? null) ? array_values($settings['testimonials']) : [];
    $selectedTeamIds = $presentation::teamMemberIds($settings);
    $features = is_array($settings['features'] ?? null) ? $settings['features'] : [];

    if (!$restoring && empty($features) && $section && !empty($section->content)) {

        $decoded = json_decode($section->content, true);

        if (is_array($decoded)) {

            $features = is_array($decoded['features'] ?? null) ? $decoded['features'] : (isset($decoded[0]) ? $decoded : []);

        }

    }



    $faqsList = is_array($settings['faqs'] ?? null) ? $settings['faqs'] : [];

    if (!$restoring && empty($faqsList) && $section && !empty($section->content)) {

        $decoded = json_decode($section->content, true);

        if (is_array($decoded)) {

            $faqsList = is_array($decoded['faqs'] ?? null) ? $decoded['faqs'] : (isset($decoded[0]) ? $decoded : []);

        }

    }

    $hasImage = $section && $section->hasMedia('section_image');

    $hasGallery = $section && $section->getMedia('section_gallery')->count() > 0;

    $hasVideo = $section && $section->hasMedia('section_video');
    $savedImage = $section?->featured_image_id;
    $imageValue = $restoring ? $editorState::text($submittedSection['featured_image_id'] ?? null) : $savedImage;
    $savedGallery = $section?->gallery_ids ?? [];
    $galleryValue = $restoring ? array_values(array_filter(is_array($submittedSection['gallery_ids'] ?? null) ? $submittedSection['gallery_ids'] : [], 'is_string')) : $savedGallery;
    $removeVideo = $restoring && in_array($submittedSection['remove_video'] ?? null, ['1', 1, true], true);

@endphp



<div class="card mb-2 section-item {{ $isNew ? 'border-success' : 'border-secondary' }}" data-section-index="{{ $i }}">
    <div class="card-header bg-light p-2 d-flex flex-wrap align-items-center justify-content-between">
        <h3 class="h6 mb-0 flex-grow-1 mr-2 ml-2" style="min-width: 0;">
            <button type="button" class="btn btn-link text-dark text-right p-1 w-100 js-toggle-section"
                    id="section-toggle-{{ $i }}" aria-controls="section-body-{{ $i }}" aria-expanded="true">
                <i class="fa fa-chevron-down js-section-chevron ml-1" aria-hidden="true"></i>
                <span class="js-section-number">{{ $isNew ? 'بخش جدید' : 'بخش ' . ($i + 1) }}</span>
                <span class="js-section-title font-weight-bold text-break">{{ $faTitle ?: ($enTitle ?: 'بدون عنوان') }}</span>
                <span class="badge badge-light js-section-type-label">{{ $presentation::TYPES[$type] ?? $storedType }}</span>
                <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }} js-section-status">{{ $isActive ? 'فعال' : 'غیرفعال' }}</span>
                <span class="badge badge-info js-section-new" @if(!$isNew) hidden @endif>جدید</span>
                @if($errors->has('sections.'.$i.'.*'))
                    <span class="badge badge-danger">نیازمند اصلاح</span>
                @endif
            </button>
        </h3>
        <div class="d-flex flex-wrap align-items-center js-section-actions" role="group" aria-label="عملیات سکشن">
            <button type="button" class="btn btn-sm btn-outline-secondary m-1 js-move-section" data-direction="up" title="انتقال به بالا" aria-label="انتقال به بالا">↑</button>
            <button type="button" class="btn btn-sm btn-outline-secondary m-1 js-move-section" data-direction="down" title="انتقال به پایین" aria-label="انتقال به پایین">↓</button>
            <button type="button" class="btn btn-sm btn-outline-primary m-1 js-edit-section"><i class="fa fa-edit" aria-hidden="true"></i> ویرایش</button>
            <button type="button" class="btn btn-sm btn-outline-info m-1 js-preview-section"><i class="fa fa-eye" aria-hidden="true"></i> پیش‌نمایش</button>
            <button type="button" class="btn btn-sm btn-outline-secondary m-1 js-duplicate-section"><i class="fa fa-copy" aria-hidden="true"></i> تکثیر</button>
            <button type="button" class="btn btn-sm btn-outline-danger m-1 js-remove-section"><i class="fa fa-trash" aria-hidden="true"></i> حذف</button>
        </div>
    </div>

    <div class="card-body js-section-body" id="section-body-{{ $i }}" aria-labelledby="section-toggle-{{ $i }}">
        <div class="js-section-preview border rounded p-3" hidden></div>
        <div class="js-section-fields">
        @if($service->exists)
            <div class="d-flex flex-wrap align-items-center justify-content-between border rounded p-2 mb-3">
                <div>
                    <button type="button" class="btn btn-sm btn-primary js-save-one-section"><i class="fa fa-save" aria-hidden="true"></i> ذخیره این سکشن</button>
                    <button type="button" class="btn btn-sm btn-outline-danger js-delete-one-section" {{ !$section ? 'hidden' : '' }}>حذف مستقل</button>
                </div>
                <small class="text-muted">فقط همین سکشن ثبت می‌شود؛ سکشن فعالِ خدمت منتشرشده بلافاصله تغییر می‌کند. ترتیب کلی با ذخیره سرویس اعمال خواهد شد.</small>
            </div>
            <div class="js-section-write-status small mb-2" role="status" aria-live="polite"></div>
        @endif
        @if($errors->has('sections.'.$i.'.*'))
            <div class="alert alert-danger js-section-errors" role="alert">
                @foreach($errors->get('sections.'.$i.'.*') as $messages)
                    @foreach($messages as $message)<div>{{ $message }}</div>@endforeach
                @endforeach
            </div>
        @endif
        <input type="hidden" name="sections[{{ $i }}][id]" value="{{ $section->id ?? '' }}">
        <input type="hidden" name="sections[{{ $i }}][order]" value="{{ $order }}" class="js-section-order">

        {{-- Row 1: Type + Order + Status --}}

        <div class="row">

            <div class="col-md-6 form-group">

                <label>نوع بخش <span class="text-danger">*</span></label>

                <select name="sections[{{ $i }}][type]" class="form-control js-section-type" required>

                    @foreach($presentation::TYPES as $key => $label)
                        <option value="{{ $key }}" {{ $type === $key && !$unknownType ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                    @if($unknownType)
                        <option value="{{ $storedType }}" data-legacy="1" selected>نوع قدیمی: {{ $storedType }}</option>
                    @endif

                </select>
                @if($legacyAlias)
                    <small class="form-text text-muted">نوع قبلی {{ $storedType }} با ذخیره به نوع سازگار {{ $type }} تبدیل می‌شود.</small>
                @endif

            </div>

            <div class="col-md-6 form-group">

                <label>وضعیت</label>

                <select name="sections[{{ $i }}][is_active]" class="form-control js-section-active">

                    <option value="1" {{ $isActive ? 'selected' : '' }}>فعال</option>

                    <option value="0" {{ !$isActive ? 'selected' : '' }}>غیرفعال</option>

                </select>

            </div>

        </div>



        <hr>



        {{-- Translation Tabs --}}

        <ul class="nav nav-pills mb-3" role="tablist">

            <li class="nav-item">

                <a class="nav-link active" data-toggle="pill" href="#sec_{{ $i }}_fa">فارسی</a>

            </li>

            <li class="nav-item">

                <a class="nav-link" data-toggle="pill" href="#sec_{{ $i }}_en">انگلیسی</a>

            </li>

        </ul>

        <div class="tab-content">

            <div class="tab-pane fade show active" id="sec_{{ $i }}_fa">

                <div class="form-group">

                    <label>عنوان (فارسی) <span class="text-danger">*</span></label>

                    <input type="text" name="sections[{{ $i }}][translations][fa][title]" value="{{ $faTitle }}" class="form-control" required>

                </div>

                <div class="form-group">

                    <label>زیرعنوان (فارسی)</label>

                    <input type="text" name="sections[{{ $i }}][translations][fa][subtitle]" value="{{ $faSubtitle }}" class="form-control">

                </div>

                <div class="form-group">

                    <label>توضیحات (فارسی)</label>

                    <textarea name="sections[{{ $i }}][translations][fa][description]" class="form-control" rows="3">{{ $faDesc }}</textarea>

                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>متن دکمه (فارسی)</label>
                        <input type="text" name="sections[{{ $i }}][translations][fa][button_text]" class="form-control" maxlength="255" value="{{ $faTranslation?->button_text }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>لینک دکمه (فارسی)</label>
                        <input type="text" name="sections[{{ $i }}][translations][fa][button_link]" class="form-control" maxlength="255" value="{{ $faTranslation?->button_link }}" placeholder="/fa/contact-us">
                    </div>
                </div>


            </div>

            <div class="tab-pane fade" id="sec_{{ $i }}_en">

                <div class="form-group">

                    <label>Title (English)</label>

                    <input type="text" name="sections[{{ $i }}][translations][en][title]" value="{{ $enTitle }}" class="form-control">

                </div>

                <div class="form-group">

                    <label>Subtitle (English)</label>

                    <input type="text" name="sections[{{ $i }}][translations][en][subtitle]" value="{{ $enSubtitle }}" class="form-control">

                </div>

                <div class="form-group">

                    <label>Description (English)</label>

                    <textarea name="sections[{{ $i }}][translations][en][description]" class="form-control" rows="3">{{ $enDesc }}</textarea>

                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>متن دکمه (English)</label>
                        <input type="text" name="sections[{{ $i }}][translations][en][button_text]" class="form-control" maxlength="255" value="{{ $enTranslation?->button_text }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>لینک دکمه (English)</label>
                        <input type="text" name="sections[{{ $i }}][translations][en][button_link]" class="form-control" maxlength="255" value="{{ $enTranslation?->button_link }}" placeholder="/fa/contact-us">
                    </div>
                </div>


            </div>

        </div>



        <hr>



        {{-- ═══════════════════════════════════════════════ --}}

        {{-- TYPE-SPECIFIC FIELDS                           --}}

        {{-- ═══════════════════════════════════════════════ --}}



        {{-- SECTION IMAGE: Shared for text, image, and video types --}}
        <div class="field-section-image mb-4" style="{{ !in_array($type, ['text', 'image', 'video', 'testimonials']) ? 'display:none;' : '' }}">
            <div class="form-group mb-0">
                <x-media-selector
                    name="sections[{{ $i }}][featured_image_id]"
                    :id="'sec_' . $i . '_featured_image_id'"
                    label="تصویر بخش"
                    collection="services"
                    button-text="انتخاب یا بارگذاری تصویر بخش"
                    :value="$imageValue"
                    :preview-url="(string) $imageValue === (string) $savedImage ? $section?->featured_image_url : null"
                />
            </div>
        </div>

        {{-- TEXT type --}}
        <div class="field-text" style="{{ $type !== 'text' ? 'display:none;' : '' }}">
            <div class="form-group">
                <label>چیدمان متن و تصویر</label>
                <select class="form-control" name="sections[{{ $i }}][settings][text_layout]">
                    @foreach($presentation::TEXT_LAYOUTS as $value => $label)
                        <option value="{{ $value }}" @selected($textLayout === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="field-cta alert alert-light border" style="{{ $type !== 'cta' ? 'display:none;' : '' }}">
            عنوان، توضیحات و متن و لینک دکمه را در تب هر زبان تعیین کنید. اگر لینک خالی باشد، به صفحه تماس می‌رود.
        </div>
        <div class="field-pricing alert alert-light border" style="{{ $type !== 'pricing' ? 'display:none;' : '' }}">
            پلن‌های فعال همین خدمت از تب پلن‌ها نمایش داده می‌شوند؛ قیمت یا پلن جدیدی در این سکشن ایجاد نمی‌شود. فقط اولین جایگاه فعال در هر زبان نمایش داده می‌شود.
        </div>



        <div class="field-portfolio" style="{{ $type !== 'portfolio' ? 'display:none;' : '' }}">
            <div class="form-group">
                <label>حداکثر تعداد نمونه‌کار</label>
                <input type="number" name="sections[{{ $i }}][settings][portfolio_limit]" class="form-control" min="1" max="9" value="{{ $portfolioLimit }}">
                <small class="form-text text-muted">فقط نمونه‌کارهای فعال و دارای ترجمه/اسلاگ زبان جاری که در ماژول نمونه‌کار به همین خدمت وصل شده‌اند، نمایش داده می‌شوند. انتخاب خدمت در همان ماژول انجام می‌شود.</small>
            </div>
            @if(\Illuminate\Support\Facades\Route::has('front.portfolios.index'))
                <p class="text-muted small">اگر چند سکشن نمونه‌کار فعال باشد، اولین جایگاه معتبر نمایش داده می‌شود.</p>
            @endif
        </div>

        <div class="field-statistics" style="{{ $type !== 'statistics' ? 'display:none;' : '' }}">
            <p class="text-muted small">حداکثر ۸ شاخص؛ عنوان و توضیح هر زبان جداگانه. برای حالت دستی مقدار و واحد واقعی خودتان را ثبت کنید. حالت خودکار شمارش را از اطلاعات منتشرشده همین خدمت می‌خواند.</p>
            <div class="statistics-list">
                @foreach($statistics as $si => $stat)
                    @include('service::admin.services.partials._statistic-item', ['sectionIndex' => $i, 'statIndex' => $si, 'statistic' => is_array($stat) ? $stat : []])
                @endforeach
            </div>
            <template class="statistic-template">
                @include('service::admin.services.partials._statistic-item', ['sectionIndex' => $i, 'statIndex' => '__STAT_INDEX__', 'statistic' => []])
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary js-add-statistic">افزودن شاخص</button>
        </div>

        <div class="field-plan_comparison alert alert-light border" style="{{ $type !== 'plan_comparison' ? 'display:none;' : '' }}">
            جدول امکانات از حداقل دو پلن فعال و ترجمه‌شده همین خدمت ساخته می‌شود. شناسه ثابت مشترک امکانات را در تب پلن‌ها وارد کنید؛ برای امکانات قدیمی بدون شناسه، عنوان‌ها باید دقیقاً یکسان باشند. قیمت‌ها همچنان در کارت‌های اصلی پلن نمایش داده می‌شوند.
        </div>

        <div class="field-related_services" style="{{ $type !== 'related_services' ? 'display:none;' : '' }}">
            <div class="form-group">
                <label>حداکثر تعداد خدمات مرتبط</label>
                <input type="number" min="1" max="6" name="sections[{{ $i }}][settings][related_services_limit]" class="form-control" value="{{ $presentation::relatedServicesLimit($settings) }}">
            </div>
            <div class="form-group">
                <label>انتخاب دستی (اختیاری، حداکثر ۶ خدمت)</label>
                <select multiple size="6" class="form-control" name="sections[{{ $i }}][settings][related_service_ids][]">
                    @foreach(($relatedServiceOptions ?? []) as $relatedId => $relatedTitle)
                        <option value="{{ $relatedId }}" @selected(in_array((string) $relatedId, $presentation::relatedServiceIds($settings), true))>{{ $relatedTitle }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">اگر هیچ خدمتی انتخاب نشود، فقط خدمات دسته‌بندی همین خدمت نمایش داده می‌شوند. در انتخاب دستی، خدمات نامعتبر یا غیرفعال پنهان می‌شوند. فقط اولین جایگاه معتبر نمایش داده می‌شود.</small>
            </div>
        </div>

        <div class="field-related_articles" style="{{ $type !== 'related_articles' ? 'display:none;' : '' }}">
            <div class="form-group">
                <label>تعداد مقالات قابل نمایش (۱ تا ۶)</label>
                <input type="number" min="1" max="6" name="sections[{{ $i }}][settings][related_articles_limit]" class="form-control" value="{{ $presentation::relatedArticlesLimit($settings) }}">
                <small class="form-text text-muted">مقالات مرتبط از ارتباط دستی در فرم مقاله، برچسب‌های مشترک یا دسته‌بندی مشترک خوانده می‌شوند. فقط مقالات منتشرشده با ترجمه آماده نمایش داده می‌شوند.</small>
            </div>
        </div>

        <div class="field-comments alert alert-light border" style="{{ $type !== 'comments' ? 'display:none;' : '' }}">
            نظرات تأییدشده همین خدمت از ماژول Comments خوانده می‌شوند. فرم ثبت نظر تابع تنظیمات و احراز هویت همان ماژول است. نظرات، محتوای آزاد کاربران هستند و به‌عنوان رضایت تأییدشده مشتری معرفی نمی‌شوند.
        </div>

        <div class="field-team" style="{{ $type !== 'team' ? 'display:none;' : '' }}">
            <div class="form-group">
                <label>انتخاب متخصصان این خدمت (حداکثر ۸ نفر)</label>
                <select multiple size="8" class="form-control" name="sections[{{ $i }}][settings][team_member_ids][]">
                    @foreach(($teamMemberOptions ?? []) as $memberId => $memberLabel)
                        <option value="{{ $memberId }}" @selected(in_array((string) $memberId, $selectedTeamIds, true))>{{ $memberLabel }}</option>
                    @endforeach
                    @foreach($selectedTeamIds as $memberId)
                        @if(!array_key_exists($memberId, $teamMemberOptions ?? []))
                            <option value="{{ $memberId }}" selected>{{ $memberId }} (در دسترس نیست)</option>
                        @endif
                    @endforeach
                </select>
                @if(empty($teamMemberOptions))
                    <p class="text-muted small">هیچ عضو قابل انتخابی دریافت نشد؛ وضعیت نصب و اطلاعات ماژول Team را بررسی کنید.</p>
                @endif
                <small class="form-text text-muted">فقط اعضای منتخب، فعال، حذف‌نشده و دارای نام در زبان جاری نمایش داده می‌شوند. نام، سمت، تصویر و پروفایل از Team خوانده می‌شود؛ بدون انتخاب، سکشن نمایش داده نمی‌شود.</small>
            </div>
        </div>

        <div class="field-testimonials" style="{{ $type !== 'testimonials' ? 'display:none;' : '' }}">
            <p class="text-muted small">حداکثر ۸ نقل‌قول واقعی را با مجوز انتشار مشتری وارد کنید. امتیاز و لینک منبع اختیاری‌اند. تصویر بخش نیز تنها در صورت داشتن مجوز و متناسب با محتوا استفاده شود. امتیاز یا نظر نمونه، لوگوی فرضی و میانگین ساختگی ثبت نکنید.</p>
            <div class="testimonials-list">
                @foreach($testimonials as $ti => $testimonial)
                    @include('service::admin.services.partials._testimonial-item', ['sectionIndex' => $i, 'testimonialIndex' => $ti, 'testimonial' => is_array($testimonial) ? $testimonial : []])
                @endforeach
            </div>
            <template class="testimonial-template">
                @include('service::admin.services.partials._testimonial-item', ['sectionIndex' => $i, 'testimonialIndex' => '__TESTIMONIAL_INDEX__', 'testimonial' => []])
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary js-add-testimonial">افزودن رضایت مشتری</button>
        </div>

        {{-- IMAGE type: Gallery (max 4 images) --}}

        <div class="field-image" style="{{ $type !== 'image' ? 'display:none;' : '' }}">

            <div class="form-group mb-0">
                <x-media-selector
                    name="sections[{{ $i }}][gallery_ids]"
                    :id="'sec_' . $i . '_gallery_ids'"
                    label="گالری تصاویر بخش (حداکثر ۴ تصویر)"
                    collection="services"
                    button-text="انتخاب یا بارگذاری تصاویر گالری"
                    :multiple="true"
                    :max="4"
                    :values="$galleryValue"
                    :previews="$galleryValue === $savedGallery ? ($section?->gallery_previews ?? []) : []"
                />
                <small class="form-text text-muted mt-1">می‌توانید تا ۴ تصویر برای گالری این بخش انتخاب کنید.</small>
            </div>

        </div>



        {{-- VIDEO type: Video URL / Upload + Thumbnail --}}

        <div class="field-video" style="{{ $type !== 'video' ? 'display:none;' : '' }}">

            <div class="row">

                <div class="col-md-6 form-group">

                    <label><i class="fa fa-link text-danger"></i> لینک ویدیو (YouTube, Vimeo, آپارات)</label>

                    <input type="url" name="sections[{{ $i }}][video_url]" value="{{ $videoUrl }}" class="form-control" placeholder="https://www.aparat.com/v/... یا https://youtube.com/..." {{ $type !== 'video' ? 'disabled' : '' }}>

                    <small class="text-muted">می‌توانید لینک ویدیو از آپارات، یوتیوب، ویمو یا لینک مستقیم فایل را وارد کنید.</small>

                </div>

                <div class="col-md-6 form-group">

                    <label><i class="fa fa-upload text-primary"></i> یا آپلود مستقیم فایل ویدیو (MP4, WebM, MOV)</label>

                    <input type="file" name="sections[{{ $i }}][video]" class="form-control-file" accept="video/mp4,video/quicktime,video/webm,video/ogg" {{ $type !== 'video' ? 'disabled' : '' }}>

                    <small class="text-muted">فرمت‌های مجاز: MP4, WebM, MOV (حداکثر 50MB)</small>



                    <div class="mt-2 p-2 border rounded bg-white js-section-video-current" @if(!$hasVideo) hidden @endif>
                        <div class="d-flex align-items-center mb-1">
                            <i class="fa fa-film fa-2x text-primary ml-2 mr-2" aria-hidden="true"></i>
                            <div class="flex-grow-1 text-truncate">
                                <span class="small font-weight-bold d-block js-section-video-name">{{ $hasVideo ? $section->getFirstMedia('section_video')?->file_name : '' }}</span>
                                <a class="btn btn-xs btn-outline-info js-section-video-link" href="{{ $hasVideo ? $section->getFirstMediaUrl('section_video') : '#' }}" target="_blank" rel="noopener noreferrer">مشاهده ویدیو</a>
                            </div>
                        </div>
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" name="sections[{{ $i }}][remove_video]" value="1" id="rm-vid-file-{{ $i }}" @checked($removeVideo) {{ $type !== 'video' ? 'disabled' : '' }}>
                            <label class="form-check-label text-danger small font-weight-bold" for="rm-vid-file-{{ $i }}">حذف فایل ویدیوی فعلی</label>
                        </div>
                    </div>

                </div>

            </div>

        </div>



        {{-- FEATURES type: Dynamic feature list (Working Process) --}}
        <div class="field-features" style="{{ $type !== 'features' ? 'display:none;' : '' }}">
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                <div>
                    <label class="font-weight-bold mb-0 text-primary" style="font-size: 16px;">
                        <i class="fa fa-list-ol text-warning mr-1"></i> مراحل کار (Working Process)
                    </label>
                    <small class="text-muted d-block">تصاویر هر مرحله مشترک بوده و عنوان و توضیحات دارای دو تب فارسی و انگلیسی می‌باشند.</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <ul class="nav nav-pills step-lang-switcher" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active py-1 px-3 btn-step-lang-fa" href="javascript:void(0)" onclick="switchStepLocale($(this), 'fa')">
                                <i class="fa fa-language"></i> فارسی
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link py-1 px-3 btn-step-lang-en" href="javascript:void(0)" onclick="switchStepLocale($(this), 'en')">
                                <i class="fa fa-globe"></i> English
                            </a>
                        </li>
                    </ul>
                    <button type="button" class="btn btn-sm btn-success mr-2 ml-2" onclick="addFeatureItem(this, '{{ $i }}')">
                        <i class="fa fa-plus"></i> افزودن مرحله جدید
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>نحوه نمایش ویژگی‌ها / مراحل</label>
                <select class="form-control" name="sections[{{ $i }}][settings][feature_layout]">
                    @foreach($presentation::FEATURE_LAYOUTS as $value => $label)
                        <option value="{{ $value }}" @selected($featureLayout === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="features-list">
                @if(!empty($features))
                    @foreach($features as $fi => $feature)
                        @php
                            $feature = is_array($feature) ? $feature : ['title' => (string) $feature];
                            $stepPad = sprintf('%02d', $loop->iteration);
                            $fImage = is_array($feature) ? ($feature['image'] ?? '') : '';
                            $fImageId = is_array($feature) ? ($feature['image_id'] ?? '') : '';

                            // Farsi data with backward-compatibility fallbacks
                            $fTitleFa = $feature['fa']['title'] ?? $feature['title_fa'] ?? $feature['title'] ?? '';
                            $fDescFa = $feature['fa']['description'] ?? $feature['description_fa'] ?? $feature['description'] ?? '';
                            $fStepTitleFa = $feature['fa']['step_title'] ?? $feature['step_title_fa'] ?? ("مرحله " . $stepPad);

                            // English data with fallbacks
                            $fTitleEn = $feature['en']['title'] ?? $feature['title_en'] ?? '';
                            $fDescEn = $feature['en']['description'] ?? $feature['description_en'] ?? '';
                            $fStepTitleEn = $feature['en']['step_title'] ?? $feature['step_title_en'] ?? ("Step " . $stepPad);
                        @endphp
                        <div class="feature-item border rounded p-3 mb-3 bg-light shadow-sm" data-feature-index="{{ $fi }}">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="badge badge-warning text-dark font-weight-bold" style="font-size: 13px;">
                                    <i class="fa fa-check-circle"></i> <span class="step-badge-text">مرحله {{ $loop->iteration }} ({{ $stepPad }})</span>
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-danger" title="حذف این مرحله" onclick="$(this).closest('.feature-item').remove()">
                                    <i class="fa fa-trash"></i> حذف مرحله
                                </button>
                            </div>

                            {{-- Shared Row: Media Picker & preview --}}
                            <div class="row align-items-center mb-2 p-2 bg-white rounded border mx-0 js-feature-media-row">
                                <div class="col-md-7">
                                    <label class="small font-weight-bold mb-1 d-block">
                                        <i class="fa fa-image text-info"></i> تصویر / آیکون مرحله (مشترک در هر دو زبان)
                                    </label>
                                    <input type="hidden" class="js-feature-image-id" name="sections[{{ $i }}][settings][features][{{ $fi }}][image_id]" value="{{ $fImageId }}" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    <input type="hidden" class="js-feature-image-url" name="sections[{{ $i }}][settings][features][{{ $fi }}][image]" value="{{ $fImage }}" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    <input type="hidden" class="js-feature-remove-flag" name="sections[{{ $i }}][remove_feature_images][{{ $fi }}]" value="{{ $restoring && !empty($submittedSection['remove_feature_images'][$fi]) ? 1 : 0 }}" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" data-feature-media-action="pick">
                                            <i class="dw dw-picture-1 mr-1"></i> انتخاب از کتابخانه رسانه
                                        </button>
                                        <button type="button" class="btn btn-outline-danger js-feature-clear-btn {{ (!empty($fImage) || !empty($fImageId)) ? '' : 'd-none' }}" data-feature-media-action="clear">
                                            <i class="dw dw-delete-3"></i> حذف تصویر
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="js-feature-preview-box d-flex align-items-center justify-content-end {{ (!empty($fImage) || !empty($fImageId)) ? '' : 'd-none' }}">
                                        <img src="{{ $fImage ?: '' }}" alt="icon" class="js-feature-preview-img mr-2 ml-2 border rounded p-1 bg-light" style="max-height: 52px; max-width: 52px; object-fit: contain;">
                                        <small class="text-muted js-feature-preview-meta font-11">{{ $fImageId ? 'شناسه: ' . $fImageId : '' }}</small>
                                    </div>
                                    <small class="text-muted text-right js-feature-empty-hint {{ (!empty($fImage) || !empty($fImageId)) ? 'd-none' : 'd-block' }}">
                                        تصویر انتخاب نشده (از آیکون‌های پیش‌فرض قالب استفاده می‌شود)
                                    </small>
                                </div>
                            </div>

                            {{-- Farsi Fields --}}
                            <div class="step-locale-pane step-locale-fa">
                                <div class="row">
                                    <div class="col-md-4 form-group mb-2">
                                        <label class="small font-weight-bold">نشان مرحله (فارسی)</label>
                                        <input type="text" name="sections[{{ $i }}][settings][features][{{ $fi }}][fa][step_title]"
                                               value="{{ $fStepTitleFa }}" class="form-control form-control-sm" placeholder="مثال: مرحله ۰۱" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    </div>
                                    <div class="col-md-8 form-group mb-2">
                                        <label class="small font-weight-bold">عنوان مرحله (فارسی) <span class="text-danger">*</span></label>
                                        <input type="text" name="sections[{{ $i }}][settings][features][{{ $fi }}][fa][title]"
                                               value="{{ $fTitleFa }}" class="form-control form-control-sm" placeholder="مثال: تحلیل رقبا و بازار" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    </div>
                                    <div class="col-12 form-group mb-0">
                                        <label class="small font-weight-bold">توضیحات مرحله (فارسی)</label>
                                        <textarea name="sections[{{ $i }}][settings][features][{{ $fi }}][fa][description]"
                                                  class="form-control form-control-sm" rows="2" placeholder="توضیحات فارسی درباره این مرحله..." {{ $type !== 'features' ? 'disabled' : '' }}>{{ $fDescFa }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- English Fields --}}
                            <div class="step-locale-pane step-locale-en" style="display: none;" dir="ltr">
                                <div class="row">
                                    <div class="col-md-4 form-group mb-2 text-left">
                                        <label class="small font-weight-bold">Step Subtitle (English)</label>
                                        <input type="text" name="sections[{{ $i }}][settings][features][{{ $fi }}][en][step_title]"
                                               value="{{ $fStepTitleEn }}" class="form-control form-control-sm text-left" placeholder="e.g. Step 01" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    </div>
                                    <div class="col-md-8 form-group mb-2 text-left">
                                        <label class="small font-weight-bold">Step Title (English)</label>
                                        <input type="text" name="sections[{{ $i }}][settings][features][{{ $fi }}][en][title]"
                                               value="{{ $fTitleEn }}" class="form-control form-control-sm text-left" placeholder="e.g. Competitor Analysis" {{ $type !== 'features' ? 'disabled' : '' }}>
                                    </div>
                                    <div class="col-12 form-group mb-0 text-left">
                                        <label class="small font-weight-bold">Step Description (English)</label>
                                        <textarea name="sections[{{ $i }}][settings][features][{{ $fi }}][en][description]"
                                                  class="form-control form-control-sm text-left" rows="2" placeholder="English description for this step..." {{ $type !== 'features' ? 'disabled' : '' }}>{{ $fDescEn }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-muted small empty-features-hint p-3 border border-dashed rounded text-center bg-white">
                        هنوز مرحله‌ای برای این بخش تعریف نشده است. روی «افزودن مرحله جدید» کلیک کنید.
                    </div>
                @endif
            </div>

            <button type="button" class="btn btn-sm btn-outline-success mt-2" onclick="addFeatureItem(this, '{{ $i }}')">
                <i class="fa fa-plus"></i> افزودن مرحله جدید
            </button>
        </div>

        {{-- FAQ type: Dynamic FAQ list --}}

        <div class="field-faq" style="{{ $type !== 'faq' ? 'display:none;' : '' }}">

            <label><i class="fa fa-question-circle text-primary"></i> سوالات متداول (FAQ)</label>

            <small class="text-muted d-block mb-2">پرسش و پاسخ‌های مربوط به این سرویس که به صورت آکاردئونی نمایش داده می‌شوند</small>

            <div class="faqs-list">

                @if(!empty($faqsList))

                    @foreach(array_values($faqsList) as $qi => $faqItem)

                        <div class="faq-item border rounded p-3 mb-2 bg-light" data-faq-index="{{ $qi }}">

                            <div class="d-flex justify-content-between align-items-center mb-2">

                                <strong class="small text-muted">سوال {{ $loop->iteration }}</strong>

                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="$(this).closest('.faq-item').remove()">

                                    <i class="fa fa-times"></i> حذف سوال

                                </button>

                            </div>

                            @php $faqItem = is_array($faqItem) ? $faqItem : []; @endphp
                            @foreach(['fa' => 'فارسی', 'en' => 'English'] as $lang => $label)
                                <div class="border rounded p-2 mb-2" dir="{{ $lang === 'fa' ? 'rtl' : 'ltr' }}">
                                    <strong>{{ $label }}</strong>
                                    <div class="form-group mb-2">
                                        <label class="small">{{ $lang === 'fa' ? 'پرسش' : 'Question' }}</label>
                                        <input type="text" name="sections[{{ $i }}][settings][faqs][{{ $qi }}][{{ $lang }}][q]"
                                               value="{{ $presentation::localized($faqItem, $lang, 'q', 'question') }}" maxlength="500" class="form-control form-control-sm">
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small">{{ $lang === 'fa' ? 'پاسخ' : 'Answer' }}</label>
                                        <textarea name="sections[{{ $i }}][settings][faqs][{{ $qi }}][{{ $lang }}][a]" class="form-control form-control-sm" rows="2">{{ $presentation::localized($faqItem, $lang, 'a', 'answer') }}</textarea>
                                    </div>
                                </div>
                            @endforeach

                        </div>

                    @endforeach

                @endif

            </div>

            <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addFaqItem(this, '{{ $i }}')">

                <i class="fa fa-plus"></i> افزودن پرسش و پاسخ جدید

            </button>

        </div>



        </div>
    </div>

</div>

