@php
    $testimonialPresentation = \Studiobarg\Service\Presentation\Support\ServiceSectionPresentation::class;
    $testimonialField = 'sections['.$sectionIndex.'][settings][testimonials]['.$testimonialIndex.']';
@endphp
<div class="testimonial-item border rounded p-3 mb-2 bg-light" data-testimonial-index="{{ $testimonialIndex }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="mb-0">
            <input type="hidden" name="{{ $testimonialField }}[is_approved]" value="0">
            <input type="checkbox" name="{{ $testimonialField }}[is_approved]" value="1" @checked(in_array($testimonial['is_approved'] ?? false, [true, 1, '1'], true))>
            متن واقعی است و مجوز انتشار دارد
        </label>
        <button type="button" class="btn btn-sm btn-outline-danger js-remove-testimonial">حذف</button>
    </div>
    @foreach(['fa' => 'فارسی', 'en' => 'English'] as $lang => $languageLabel)
        <div class="border rounded p-2 mb-2" dir="{{ $lang === 'fa' ? 'rtl' : 'ltr' }}">
            <strong>{{ $languageLabel }}</strong>
            <div class="row">
                <div class="col-md-6 form-group mb-2">
                    <label class="small">{{ $lang === 'fa' ? 'نام / عنوان مشتری' : 'Customer name' }}</label>
                    <input type="text" maxlength="160" class="form-control form-control-sm" name="{{ $testimonialField }}[{{ $lang }}][name]" value="{{ $testimonialPresentation::localized($testimonial, $lang, 'name') }}">
                </div>
                <div class="col-md-6 form-group mb-2">
                    <label class="small">{{ $lang === 'fa' ? 'سمت / شرکت (اختیاری)' : 'Role / company (optional)' }}</label>
                    <input type="text" maxlength="200" class="form-control form-control-sm" name="{{ $testimonialField }}[{{ $lang }}][position]" value="{{ $testimonialPresentation::localized($testimonial, $lang, 'position') }}">
                </div>
                <div class="col-12 form-group mb-0">
                    <label class="small">{{ $lang === 'fa' ? 'نقل‌قول واقعی مشتری' : 'Actual customer quote' }}</label>
                    <textarea rows="3" maxlength="2000" class="form-control form-control-sm" name="{{ $testimonialField }}[{{ $lang }}][quote]">{{ $testimonialPresentation::localized($testimonial, $lang, 'quote') }}</textarea>
                </div>
            </div>
        </div>
    @endforeach
    <div class="row">
        <div class="col-md-4 form-group mb-0">
            <label class="small">امتیاز واقعی (اختیاری)</label>
            <select class="form-control form-control-sm" name="{{ $testimonialField }}[rating]">
                <option value="">بدون امتیاز</option>
                @for($ratingValue = 1; $ratingValue <= 5; $ratingValue++)
                    <option value="{{ $ratingValue }}" @selected((string) ($testimonial['rating'] ?? '') === (string) $ratingValue)>{{ $ratingValue }}/5</option>
                @endfor
            </select>
        </div>
        <div class="col-md-8 form-group mb-0">
            <label class="small">لینک منبع (اختیاری)</label>
            <input type="url" maxlength="2048" dir="ltr" class="form-control form-control-sm" name="{{ $testimonialField }}[source_url]" value="{{ is_string($testimonial['source_url'] ?? null) ? $testimonial['source_url'] : '' }}">
        </div>
    </div>
</div>
