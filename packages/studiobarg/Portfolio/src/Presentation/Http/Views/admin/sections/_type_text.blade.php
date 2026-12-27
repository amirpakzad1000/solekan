{{-- Section Type: Text — locale-aware
     Variables: $prefix (string), $locale (string: 'fa'|'en')
--}}
@php $locale ??= 'fa'; $dir = ($locale === 'fa') ? 'rtl' : 'ltr'; @endphp

<div class="form-group">
    <label>محتوا{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <textarea name="translations[{{ $locale }}][content]"
              id="{{ $prefix }}-text-content"
              class="form-control"
              rows="8"
              dir="{{ $dir }}"
              placeholder="{{ $locale === 'fa' ? 'محتوای متنی بخش را وارد کنید...' : 'Enter section text content...' }}"></textarea>
    <small class="text-muted">{{ $locale === 'fa' ? 'می‌توانید از HTML استفاده کنید' : 'HTML allowed' }}</small>
</div>

<div class="form-group">
    <label>توضیحات{{ $locale === 'en' ? ' (EN)' : '' }}</label>
    <textarea name="translations[{{ $locale }}][description]"
              id="{{ $prefix }}-text-description"
              class="form-control"
              rows="3"
              dir="{{ $dir }}"
              placeholder="{{ $locale === 'fa' ? 'توضیحات اختیاری...' : 'Optional description...' }}"></textarea>
</div>
