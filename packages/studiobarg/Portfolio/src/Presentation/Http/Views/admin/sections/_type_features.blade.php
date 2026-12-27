{{-- Section Type: Features — bilingual
     Variables: $prefix (string), $locale (string: 'fa'|'en')
--}}
@php $locale ??= 'fa'; $dir = ($locale === 'fa') ? 'rtl' : 'ltr'; @endphp

<div class="form-group">
    <label>توضیحات بخش{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <textarea name="translations[{{ $locale }}][description]"
              id="{{ $prefix }}-features-description"
              class="form-control"
              rows="2"
              dir="{{ $dir }}"
              placeholder="{{ $locale === 'fa' ? 'توضیحات اختیاری بخش ویژگی‌ها...' : 'Optional features section description...' }}"></textarea>
</div>

<div class="form-group mt-3">
    <label class="font-weight-bold">
        <i class="fa fa-list-check"></i> 
        {{ $locale === 'fa' ? 'مواردی که انجام شده / ویژگی‌ها (فارسی)' : 'Action Items / Features (English)' }}
    </label>
    <div id="{{ $prefix }}-features-items" class="features-items-container" data-locale="{{ $locale }}" data-prefix="{{ $prefix }}"></div>
    <button type="button"
            class="btn btn-outline-primary btn-sm mt-2 features-add-item-btn"
            data-prefix="{{ $prefix }}"
            data-locale="{{ $locale }}">
        <i class="fa fa-plus"></i> {{ $locale === 'fa' ? 'افزودن مورد جدید' : 'Add New Item' }}
    </button>
</div>

<template id="{{ $prefix }}-feature-item-template">
    <div class="feature-item card card-body p-2 mb-2 bg-light border">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fa fa-check text-success"></i></span>
                    </div>
                    <input type="text" name="metadata[features][{{ $locale }}][__INDEX__][title]"
                           class="form-control"
                           dir="{{ $dir }}"
                           placeholder="{{ $locale === 'fa' ? 'متن ویژگی (مثلاً: بررسی و تحلیل نیازهای مخاطب هدف)' : 'Item text (e.g. Conduct user research and audience analysis)' }}">
                </div>
            </div>
            <div class="col-md-3">
                <input type="text" name="metadata[features][{{ $locale }}][__INDEX__][icon]"
                       class="form-control form-control-sm"
                       placeholder="آیکون (پیش‌فرض: far fa-check)"
                       value="far fa-check" dir="ltr">
            </div>
            <div class="col-md-1 text-center">
                <button type="button" class="btn btn-outline-danger btn-sm features-remove-item-btn" title="حذف">
                    <i class="fa fa-times"></i>
                </button>
            </div>
        </div>
    </div>
</template>
