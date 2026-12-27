{{-- Section Type: Image / Grow Business — Locale-specific fields
     Variables: $prefix (string), $locale (string: 'fa'|'en')
--}}
@php $locale ??= 'fa'; $dir = ($locale === 'fa') ? 'rtl' : 'ltr'; @endphp

<div class="form-group mb-3">
    <label>نشان یا عنوان فرعی{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text"><i class="fa fa-tag text-primary"></i></span>
        </div>
        <input type="text" name="metadata[badge][{{ $locale }}]"
               id="{{ $prefix }}-image-badge"
               class="form-control"
               dir="{{ $dir }}"
               placeholder="{{ $locale === 'fa' ? 'مثال: رشد و گسترش کسب‌وکار' : 'e.g. Business Growth' }}">
    </div>
</div>

<div class="form-group mb-3">
    <label>توضیحات بخش{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <textarea name="translations[{{ $locale }}][description]"
              id="{{ $prefix }}-image-description"
              class="form-control" rows="2"
              dir="{{ $dir }}"
              placeholder="{{ $locale === 'fa' ? 'توضیحات کوتاه درباره استراتژی رشد این پروژه...' : 'Short description of the growth strategy for this project...' }}"></textarea>
</div>

<div class="card bg-light border mb-3">
    <div class="card-header py-2 font-weight-bold">
        <i class="fa fa-chart-line text-success"></i> 
        {{ $locale === 'fa' ? 'دو ویژگی و شاخص اصلی رشد کسب‌وکار (فارسی)' : 'Two Main Growth Features & Metrics (English)' }}
    </div>
    <div class="card-body p-3">
        {{-- ویژگی ۱ --}}
        <h6 class="text-primary font-weight-bold mb-2">
            <i class="fa fa-check-circle"></i> {{ $locale === 'fa' ? 'ویژگی اول' : 'Feature 1' }}
        </h6>
        <div class="row">
            <div class="col-md-6 mb-2">
                <input type="text" name="metadata[stats][0][title][{{ $locale }}]"
                       id="{{ $prefix }}-image-stat0-title"
                       class="form-control form-control-sm"
                       dir="{{ $dir }}"
                       placeholder="{{ $locale === 'fa' ? 'عنوان ویژگی ۱ (مثلاً: افزایش فروش)' : 'Feature 1 Title (e.g. Increase Sales)' }}">
            </div>
            <div class="col-md-6 mb-2">
                <input type="text" name="metadata[stats][0][description][{{ $locale }}]"
                       id="{{ $prefix }}-image-stat0-desc"
                       class="form-control form-control-sm"
                       dir="{{ $dir }}"
                       placeholder="{{ $locale === 'fa' ? 'توضیح کوتاه ویژگی ۱...' : 'Feature 1 short description...' }}">
            </div>
        </div>

        <hr class="my-2">

        {{-- ویژگی ۲ --}}
        <h6 class="text-primary font-weight-bold mb-2">
            <i class="fa fa-check-circle"></i> {{ $locale === 'fa' ? 'ویژگی دوم' : 'Feature 2' }}
        </h6>
        <div class="row">
            <div class="col-md-6 mb-2">
                <input type="text" name="metadata[stats][1][title][{{ $locale }}]"
                       id="{{ $prefix }}-image-stat1-title"
                       class="form-control form-control-sm"
                       dir="{{ $dir }}"
                       placeholder="{{ $locale === 'fa' ? 'عنوان ویژگی ۲ (مثلاً: کاهش هزینه‌ها)' : 'Feature 2 Title (e.g. Reduce Costs)' }}">
            </div>
            <div class="col-md-6 mb-2">
                <input type="text" name="metadata[stats][1][description][{{ $locale }}]"
                       id="{{ $prefix }}-image-stat1-desc"
                       class="form-control form-control-sm"
                       dir="{{ $dir }}"
                       placeholder="{{ $locale === 'fa' ? 'توضیح کوتاه ویژگی ۲...' : 'Feature 2 short description...' }}">
            </div>
        </div>
    </div>
</div>

