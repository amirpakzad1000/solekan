{{-- Section Type: Quote — locale-aware
     Variables: $prefix (string), $locale (string: 'fa'|'en')
--}}
@php $locale ??= 'fa'; $dir = ($locale === 'fa') ? 'rtl' : 'ltr'; @endphp

<div class="form-group">
    <label>متن نقل‌قول{{ $locale === 'en' ? ' (EN)' : '' }} <span class="text-danger">*</span></label>
    <textarea name="translations[{{ $locale }}][content]"
              id="{{ $prefix }}-quote-content"
              class="form-control"
              rows="4"
              dir="{{ $dir }}"
              placeholder="{{ $locale === 'fa' ? 'متن نقل‌قول را وارد کنید...' : 'Enter quote text...' }}"></textarea>
</div>

<div class="form-group">
    <label>منبع / گوینده{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <input type="text"
           name="translations[{{ $locale }}][description]"
           id="{{ $prefix }}-quote-description"
           class="form-control"
           dir="{{ $dir }}"
           placeholder="{{ $locale === 'fa' ? 'نام گوینده یا منبع...' : 'Author or source name...' }}">
    <small class="text-muted">{{ $locale === 'fa' ? 'مثال: علی رضایی، مدیر پروژه' : 'e.g. John Doe, Project Manager' }}</small>
</div>
