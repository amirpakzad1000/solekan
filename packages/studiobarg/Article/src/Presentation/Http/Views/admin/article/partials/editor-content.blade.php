@php
    $english = $locale === 'en';
    $suffix = $english ? '_en' : '';
    $titleField = 'title' . $suffix;
    $slugField = 'slug' . $suffix;
    $excerptField = 'excerpt' . $suffix;
    $slugKey = "translations.{$locale}.slug";
    $deltaField = 'body_delta' . $suffix;
    $delta = old($deltaField, $translation?->body_delta);
    $delta = is_array($delta) ? json_encode($delta, JSON_UNESCAPED_UNICODE) : (string) $delta;
@endphp
<div class="form-group">
    <label for="title_{{ $locale }}">عنوان @unless($english)<span class="text-danger">*</span>@endunless</label>
    <input type="text" name="{{ $titleField }}" id="title_{{ $locale }}" data-slug-source="{{ $locale }}"
           dir="{{ $english ? 'ltr' : 'rtl' }}" maxlength="255" class="form-control @error($titleField) is-invalid @enderror"
           value="{{ old($titleField, $translation?->title ?? '') }}" @unless($english) required @endunless>
    <div class="d-flex justify-content-between mt-1">
        <small class="text-muted">حداکثر ۲۵۵ کاراکتر</small>
        <small class="text-muted"><strong class="seo-char-counter" data-max="255">0 / 255</strong></small>
    </div>
    @error($titleField)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <label for="slug_{{ $locale }}">نامک (Slug)</label>
    <div class="input-group">
        <input type="text" name="translations[{{ $locale }}][slug]" id="slug_{{ $locale }}" data-slug-target="{{ $locale }}" maxlength="255"
               dir="ltr" class="form-control {{ $errors->has($slugKey) || $errors->has($slugField) ? 'is-invalid' : '' }}"
               value="{{ old($slugKey, old($slugField, $slug ?? '')) }}" placeholder="تولید خودکار از روی عنوان">
        <div class="input-group-append">
            <button type="button" class="btn btn-outline-secondary" data-slug-refresh="{{ $locale }}" aria-label="بازتولید نامک" title="بازتولید نامک">
                <i class="fa fa-sync-alt" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    @error($slugKey)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @error($slugField)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <small class="form-text text-muted">با تایپ دستی، تولید خودکار نامک متوقف می‌شود.</small>
</div>
<div class="form-group">
    <label for="excerpt_{{ $locale }}">خلاصه مقاله</label>
    <textarea id="excerpt_{{ $locale }}" name="{{ $excerptField }}" dir="{{ $english ? 'ltr' : 'rtl' }}" maxlength="1000" class="form-control @error($excerptField) is-invalid @enderror" rows="3">{{ old($excerptField, $translation?->excerpt ?? '') }}</textarea>
    <div class="d-flex justify-content-between mt-1">
        <small class="text-muted">حداکثر ۱۰۰۰ کاراکتر</small>
        <small class="text-muted"><strong class="seo-char-counter" data-max="1000">0 / 1000</strong></small>
    </div>
    @error($excerptField)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="form-group mb-0">
    <label id="article-editor-label-{{ $locale }}">محتوای مقاله @unless($english)<span class="text-danger">*</span>@endunless</label>
    @if($english)
        <input type="hidden" name="body_delta_en" id="article-body-delta-en" value="{{ $delta }}">
        <input type="hidden" name="body_html_en" id="article-body-html-en" value="{{ old('body_html_en', $translation?->body_html ?? '') }}">
        <div id="article-body-en-editor" class="article-editorjs-en" aria-labelledby="article-editor-label-en" data-media-upload-url="{{ route('admin.media.upload.store') }}" dir="ltr"></div>
        @error('body_html_en')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @error('body_delta_en')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @else
        <textarea name="body" id="article-body" class="form-control" rows="10" style="display:none">{{ old('body', $translation?->body_html ?? '') }}</textarea>
        <input type="hidden" name="body_delta" id="article-body-delta" value="{{ $delta }}">
        <div id="article-body-editor" aria-labelledby="article-editor-label-fa" data-media-upload-url="{{ route('admin.media.upload.store') }}"></div>
        @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @error('body_delta')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @endif
    <div class="d-flex justify-content-between mt-1">
        <small class="text-muted">تعداد حروف محتوا</small>
        <small class="text-muted"><strong id="{{ $english ? 'article-body-en-char-counter' : 'article-body-char-counter' }}">0</strong></small>
    </div>
</div>
