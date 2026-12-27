<div class="tab-pane fade" id="section_tab">

    <div class="card my-3">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">بخش‌های محتوای سرویس</h5>

            <button type="button" id="btn-add-section" class="btn btn-success btn-sm">

                <i class="fa fa-plus"></i> افزودن بخش جدید

            </button>

        </div>

        <div class="card-body">

            <div class="d-flex flex-wrap align-items-center mb-3" id="section-editor-toolbar">
                <div class="form-group mb-2 ml-2 mr-2 flex-grow-1">
                    <label class="sr-only" for="section-search">جستجوی سکشن‌ها</label>
                    <input type="search" class="form-control form-control-sm" id="section-search" placeholder="جستجو بر اساس عنوان یا نوع سکشن">
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mb-2 ml-1" id="section-expand-all">باز کردن همه</button>
                <button type="button" class="btn btn-sm btn-outline-secondary mb-2 ml-1" id="section-collapse-all">بستن همه</button>
                <button type="button" class="btn btn-sm btn-outline-warning mb-2 ml-1" id="section-undo-delete" hidden>بازگردانی حذف</button>
                <span id="section-count-label" class="text-muted small mb-2 mr-2" role="status" aria-live="polite"></span>
            </div>
            <p class="small text-muted mb-3">برای مرتب‌سازی از فلش‌ها استفاده کنید. باز و بسته کردن سکشن‌ها اطلاعات را تغییر نمی‌دهد. افزودن، تکثیر، ویرایش یا حذف پس از ذخیره کلی سرویس اعمال می‌شود.</p>
            <div id="section-editor-message" class="small mb-2" role="status" aria-live="polite"></div>
            <div id="section-empty" class="text-center text-muted border rounded p-4 mb-2" hidden>هنوز سکشنی وجود ندارد.</div>
            <div id="section-no-results" class="text-muted text-center p-3" hidden>سکشنی با این عبارت پیدا نشد.</div>
            @if($attemptedSectionEditor && !$sectionEditorRestoring)
                <div class="alert alert-warning">ارسال قبلی فرم کامل نبوده است. برای جلوگیری از حذف ناخواسته، سکشن‌های ذخیره‌شده دوباره بارگذاری شدند. محدودیت‌های PHP را بررسی کنید و تغییرات را مجدداً وارد کنید.</div>
            @elseif($sectionEditorRestoring)
                <div class="alert alert-info">تغییرات متنی ارسال قبلی بازیابی شده‌اند؛ فایل‌های آپلودی انتخاب‌نشده را دوباره انتخاب کنید.</div>
            @endif
            <div id="sections-wrapper">

                @foreach($sectionEditorRows as $row)
                    @include('service::admin.services.partials._section-item', [
                        'index' => $row['index'],
                        'section' => $row['section'],
                        'submittedSection' => $row['input'],
                        'isNew' => $row['isNew'],
                    ])
                @endforeach
            </div>

        </div>

    </div>

</div>



{{-- Hidden Template for new sections --}}

<template id="section-template">

    @include('service::admin.services.partials._section-item', [

        'index' => '__INDEX__',

        'section' => null,
        'submittedSection' => null,

        'isNew' => true,

    ])

</template>



@push('style')
<style>
    #section_tab [hidden] { display: none !important; }
    #sections-wrapper .js-toggle-section { white-space: normal; text-decoration: none; }
    #sections-wrapper .js-toggle-section[aria-expanded="false"] .js-section-chevron { transform: rotate(90deg); }
    #sections-wrapper .js-section-title { overflow-wrap: anywhere; }
    #sections-wrapper .js-section-preview-text { white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
@endpush

@push('js')
<script src="{{ asset('assets/js/service-sections.js') }}"></script>
<script src="{{ asset('assets/js/service-sections-write.js') }}"></script>
<script>

$(document).ready(function() {

    const wrapper = document.getElementById('sections-wrapper');
    if (!wrapper) return;

    const sectionEditor = window.ServiceSectionEditor?.init({
        wrapper,
        template: document.getElementById('section-template'),
        onInsert: function (card, index) {
            // Use the existing picker manager rather than cloning its live widgets.
            if (window.MediaSelectorManager && typeof window.MediaSelectorManager.cloneInstance === 'function') {
                window.MediaSelectorManager.cloneInstance('sec___INDEX___featured_image_id', 'sec_' + index + '_featured_image_id');
                window.MediaSelectorManager.cloneInstance('sec___INDEX___gallery_ids', 'sec_' + index + '_gallery_ids');
            }
            toggleSectionFields($(card));
        }
    });

    if (sectionEditor && window.ServiceSectionIndependentWriter) {
        window.ServiceSectionIndependentWriter.init({wrapper, refresh: sectionEditor.refresh});
    }

    $(document).on('click', '.js-add-statistic', function () {
        const container = $(this).closest('.field-statistics');
        const list = container.find('.statistics-list');
        const rows = list.children('.statistic-item');
        if (rows.length >= 8) return;
        const indexes = rows.map(function () {
            return Number($(this).attr('data-stat-index')) || 0;
        }).get();
        const index = indexes.length ? Math.max(...indexes) + 1 : 0;
        list.append(container.find('.statistic-template').html().replace(/__STAT_INDEX__/g, index));
    });
    $(document).on('click', '.js-remove-statistic', function () {
        $(this).closest('.statistic-item').remove();
    });

    $(document).on('click', '.js-add-testimonial', function () {
        const container = $(this).closest('.field-testimonials');
        const list = container.find('.testimonials-list');
        const rows = list.children('.testimonial-item');
        if (rows.length >= 8) return;
        const indexes = rows.map(function () {
            return Number($(this).attr('data-testimonial-index')) || 0;
        }).get();
        const index = indexes.length ? Math.max(...indexes) + 1 : 0;
        list.append(container.find('.testimonial-template').html().replace(/__TESTIMONIAL_INDEX__/g, index));
    });
    $(document).on('click', '.js-remove-testimonial', function () {
        $(this).closest('.testimonial-item').remove();
    });

    // Toggle fields based on type change

    $(document).on('change', '.js-section-type', function() {

        toggleSectionFields($(this).closest('.section-item'));

    });



    // Initialize existing sections

    $('#sections-wrapper > .section-item').each(function() {

        toggleSectionFields($(this));

    });

    // Sync section translation tabs with steps locale
    $(document).on('shown.bs.tab', 'a[data-toggle="pill"]', function(e) {
        let href = $(e.target).attr('href');
        if (href && href.indexOf('_fa') !== -1) {
            let sectionCard = $(e.target).closest('.section-item');
            sectionCard.find('.btn-step-lang-fa').trigger('click');
        } else if (href && href.indexOf('_en') !== -1) {
            let sectionCard = $(e.target).closest('.section-item');
            sectionCard.find('.btn-step-lang-en').trigger('click');
        }
    });



    function toggleSectionFields(sectionCard) {

        let type = sectionCard.find('.js-section-type').val();

        // Hide all type-specific fields and disable their inputs to prevent empty inputs from overriding active ones

        sectionCard.find('.field-text, .field-image, .field-video, .field-features, .field-faq, .field-cta, .field-pricing, .field-portfolio, .field-statistics, .field-plan_comparison, .field-related_services, .field-related_articles, .field-comments, .field-team, .field-testimonials')

            .hide()

            .find(':input').prop('disabled', true);



        // Show relevant field container and enable its inputs

        let activeField = sectionCard.find('.field-' + (['text', 'image', 'video', 'features', 'faq', 'cta', 'pricing', 'portfolio', 'statistics', 'plan_comparison', 'related_services', 'related_articles', 'comments', 'team', 'testimonials'].includes(type) ? type : 'text'));

        activeField.show().find(':input').prop('disabled', false);

        // Manage shared section image (shown for text, image, video)
        let imgContainer = sectionCard.find('.field-section-image');
        if (['text', 'image', 'video', 'testimonials'].includes(type)) {
            imgContainer.show().find(':input').prop('disabled', false);
            let labelEl = imgContainer.find('label.font-weight-bold');
            if (type === 'video') {
                labelEl.text('تصویر پیش‌نمایش ویدیو (کاور)');
            } else if (type === 'image') {
                labelEl.text('تصویر اصلی بخش');
            } else {
                labelEl.text('تصویر بخش');
            }
        } else {
            imgContainer.hide().find(':input').prop('disabled', true);
        }

    }

});



// Switch language for steps in features section
function switchStepLocale(btn, locale) {
    let sectionCard = $(btn).closest('.section-item');
    sectionCard.find('.step-lang-switcher .nav-link').removeClass('active');
    sectionCard.find('.btn-step-lang-' + locale).addClass('active');

    if (locale === 'fa') {
        sectionCard.find('.step-locale-en').hide();
        sectionCard.find('.step-locale-fa').fadeIn(150);
    } else {
        sectionCard.find('.step-locale-fa').hide();
        sectionCard.find('.step-locale-en').fadeIn(150);
    }
}

// Add feature item for features type (bilingual)
function addFeatureItem(btn, index) {
    let sectionCard = $(btn).closest('.section-item');
    let idInput = sectionCard.find('input[name^="sections["][name$="][id]"]');
    if (idInput.length) {
        let match = idInput.attr('name').match(/sections\[(\w+)\]/);
        if (match && match[1]) {
            index = match[1];
        }
    }
    let wrapper = $(btn).closest('.field-features').find('.features-list');
    wrapper.find('.empty-features-hint').remove();
    let featureIndex = 0;
    wrapper.find('.feature-item').each(function () {
        let existingIdx = parseInt($(this).attr('data-feature-index'), 10);
        if (!isNaN(existingIdx) && existingIdx >= featureIndex) {
            featureIndex = existingIdx + 1;
        } else {
            featureIndex++;
        }
    });
    let stepNumber = wrapper.find('.feature-item').length + 1;
    let stepPad = stepNumber < 10 ? '0' + stepNumber : stepNumber;

    // Check currently active locale tab in this section
    let activeLocale = sectionCard.find('.step-lang-switcher .btn-step-lang-en').hasClass('active') ? 'en' : 'fa';
    let isFaVisible = activeLocale === 'fa';

    let html = `
        <div class="feature-item border rounded p-3 mb-3 bg-light shadow-sm" data-feature-index="${featureIndex}">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                <span class="badge badge-warning text-dark font-weight-bold" style="font-size: 13px;">
                    <i class="fa fa-check-circle"></i> <span class="step-badge-text">مرحله ${stepNumber} (${stepPad})</span>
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
                    <input type="hidden" class="js-feature-image-id" name="sections[${index}][settings][features][${featureIndex}][image_id]" value="">
                    <input type="hidden" class="js-feature-image-url" name="sections[${index}][settings][features][${featureIndex}][image]" value="">
                    <input type="hidden" class="js-feature-remove-flag" name="sections[${index}][remove_feature_images][${featureIndex}]" value="0">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" data-feature-media-action="pick">
                            <i class="dw dw-picture-1 mr-1"></i> انتخاب از کتابخانه رسانه
                        </button>
                        <button type="button" class="btn btn-outline-danger js-feature-clear-btn d-none" data-feature-media-action="clear">
                            <i class="dw dw-delete-3"></i> حذف تصویر
                        </button>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="js-feature-preview-box d-flex align-items-center justify-content-end d-none">
                        <img src="" alt="icon" class="js-feature-preview-img mr-2 ml-2 border rounded p-1 bg-light" style="max-height: 52px; max-width: 52px; object-fit: contain;">
                        <small class="text-muted js-feature-preview-meta font-11"></small>
                    </div>
                    <small class="text-muted text-right js-feature-empty-hint d-block">
                        تصویر انتخاب نشده (از آیکون‌های پیش‌فرض قالب استفاده می‌شود)
                    </small>
                </div>
            </div>

            {{-- Farsi Fields --}}
            <div class="step-locale-pane step-locale-fa" style="${isFaVisible ? '' : 'display: none;'}">
                <div class="row">
                    <div class="col-md-4 form-group mb-2">
                        <label class="small font-weight-bold">نشان مرحله (فارسی)</label>
                        <input type="text" name="sections[${index}][settings][features][${featureIndex}][fa][step_title]"
                               value="مرحله ${stepPad}" class="form-control form-control-sm" placeholder="مثال: مرحله ۰۱">
                    </div>
                    <div class="col-md-8 form-group mb-2">
                        <label class="small font-weight-bold">عنوان مرحله (فارسی) <span class="text-danger">*</span></label>
                        <input type="text" name="sections[${index}][settings][features][${featureIndex}][fa][title]"
                               class="form-control form-control-sm" placeholder="مثال: تحلیل رقبا و بازار">
                    </div>
                    <div class="col-12 form-group mb-0">
                        <label class="small font-weight-bold">توضیحات مرحله (فارسی)</label>
                        <textarea name="sections[${index}][settings][features][${featureIndex}][fa][description]"
                                  class="form-control form-control-sm" rows="2" placeholder="توضیحات فارسی درباره این مرحله..."></textarea>
                    </div>
                </div>
            </div>

            {{-- English Fields --}}
            <div class="step-locale-pane step-locale-en" style="${isFaVisible ? 'display: none;' : ''}" dir="ltr">
                <div class="row">
                    <div class="col-md-4 form-group mb-2 text-left">
                        <label class="small font-weight-bold">Step Subtitle (English)</label>
                        <input type="text" name="sections[${index}][settings][features][${featureIndex}][en][step_title]"
                               value="Step ${stepPad}" class="form-control form-control-sm text-left" placeholder="e.g. Step 01">
                    </div>
                    <div class="col-md-8 form-group mb-2 text-left">
                        <label class="small font-weight-bold">Step Title (English)</label>
                        <input type="text" name="sections[${index}][settings][features][${featureIndex}][en][title]"
                               class="form-control form-control-sm text-left" placeholder="e.g. Competitor Analysis">
                    </div>
                    <div class="col-12 form-group mb-0 text-left">
                        <label class="small font-weight-bold">Step Description (English)</label>
                        <textarea name="sections[${index}][settings][features][${featureIndex}][en][description]"
                                  class="form-control form-control-sm text-left" rows="2" placeholder="English description for this step..."></textarea>
                    </div>
                </div>
            </div>
        </div>`;
    wrapper.append(html);
}

// Document-level delegation for Feature/Step Media Picker buttons (existing + dynamically added rows)
$(document).on('click', '[data-feature-media-action]', function(e) {
    e.preventDefault();
    let action = $(this).data('feature-media-action');
    let row = $(this).closest('.js-feature-media-row');
    if (!row.length) return;

    let idInput = row.find('.js-feature-image-id');
    let urlInput = row.find('.js-feature-image-url');
    let removeFlag = row.find('.js-feature-remove-flag');
    let previewBox = row.find('.js-feature-preview-box');
    let previewImg = row.find('.js-feature-preview-img');
    let previewMeta = row.find('.js-feature-preview-meta');
    let emptyHint = row.find('.js-feature-empty-hint');
    let clearBtn = row.find('.js-feature-clear-btn');

    if (action === 'pick') {
        if (window.MediaSelectorManager && typeof window.MediaSelectorManager.pick === 'function') {
            window.MediaSelectorManager.pick({
                multiple: false,
                collection: 'services',
                onSelect: function(media) {
                    if (!media) return;
                    let mId = media.id || media.mediaId || '';
                    let mUrl = media.url || '';
                    idInput.val(mId);
                    urlInput.val(mUrl);
                    removeFlag.val('0');
                    if (mUrl) {
                        previewImg.attr('src', mUrl);
                    }
                    previewMeta.text(mId ? ('شناسه: ' + mId) : '');
                    previewBox.removeClass('d-none').addClass('d-flex');
                    clearBtn.removeClass('d-none');
                    emptyHint.removeClass('d-block').addClass('d-none');
                }
            });
        }
    } else if (action === 'clear') {
        idInput.val('');
        urlInput.val('');
        removeFlag.val('1');
        previewImg.attr('src', '');
        previewMeta.text('');
        previewBox.removeClass('d-flex').addClass('d-none');
        clearBtn.addClass('d-none');
        emptyHint.removeClass('d-none').addClass('d-block');
    }
});

// Add FAQ item for faq type

function addFaqItem(btn, index) {

    let wrapper = $(btn).closest('.field-faq').find('.faqs-list');

    const previousIndexes = wrapper.find('.faq-item').map(function () {
        return Number($(this).attr('data-faq-index')) || 0;
    }).get();
    const faqIndex = previousIndexes.length ? Math.max(...previousIndexes) + 1 : 0;
    const number = wrapper.find('.faq-item').length + 1;
    const fields = [['fa', 'فارسی'], ['en', 'English']].map(([lang, label]) => `
        <div class="border rounded p-2 mb-2" dir="${lang === 'fa' ? 'rtl' : 'ltr'}">
            <strong>${label}</strong>
            <div class="form-group mb-2">
                <label class="small">${lang === 'fa' ? 'پرسش' : 'Question'}</label>
                <input type="text" name="sections[${index}][settings][faqs][${faqIndex}][${lang}][q]" class="form-control form-control-sm" maxlength="500">
            </div>
            <div class="form-group mb-0">
                <label class="small">${lang === 'fa' ? 'پاسخ' : 'Answer'}</label>
                <textarea name="sections[${index}][settings][faqs][${faqIndex}][${lang}][a]" class="form-control form-control-sm" rows="2"></textarea>
            </div>
        </div>`).join('');
    const html = `
        <div class="faq-item border rounded p-3 mb-2 bg-light" data-faq-index="${faqIndex}">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="small text-muted">سوال ${number}</strong>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="$(this).closest('.faq-item').remove()">
                    <i class="fa fa-times"></i> حذف سوال
                </button>
            </div>
            ${fields}
        </div>`;

    wrapper.append(html);

}

</script>

@endpush

