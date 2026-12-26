<div class="form-group">
    <label for="seo_title_en">عنوان SEO (انگلیسی)</label>
    <input type="text" name="seo_title_en" id="seo_title_en" dir="ltr" maxlength="60" class="form-control @error('seo_title_en') is-invalid @enderror" value="{{ old('seo_title_en', $seoEn?->meta_title ?? $article?->seoMetas?->firstWhere('locale', 'en')?->meta_title ?? $translationEn?->seo_title ?? '') }}">
    <div class="d-flex justify-content-between mt-1">
        <small class="text-muted">Max 60</small>
        <small class="text-muted"><strong class="seo-char-counter" data-max="60">0 / 60</strong></small>
    </div>
    @error('seo_title_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <label for="seo_description_en">توضیحات SEO (انگلیسی)</label>
    <textarea name="seo_description_en" id="seo_description_en" dir="ltr" maxlength="160" class="form-control @error('seo_description_en') is-invalid @enderror" rows="2">{{ old('seo_description_en', $seoEn?->meta_description ?? $article?->seoMetas?->firstWhere('locale', 'en')?->meta_description ?? $translationEn?->seo_description ?? '') }}</textarea>
    <div class="d-flex justify-content-between mt-1">
        <small class="text-muted">Max 160</small>
        <small class="text-muted"><strong class="seo-char-counter" data-max="160">0 / 160</strong></small>
    </div>
    @error('seo_description_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <label for="seo_robots_en">Robots (English)</label>
    <select id="seo_robots_en" name="seo_robots_en" class="custom-select form-control @error('seo_robots_en') is-invalid @enderror">
        <option value="">پیش‌فرض (index,follow)</option>
        @foreach(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'] as $robotsOption)
            <option value="{{ $robotsOption }}" @selected(old('seo_robots_en', $seoEn?->robots ?? '') === $robotsOption)>{{ $robotsOption }}</option>
        @endforeach
    </select>
    @error('seo_robots_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <label for="seo_canonical_url_en">Canonical URL (English)</label>
    <input type="url" id="seo_canonical_url_en" name="seo_canonical_url_en" maxlength="255" class="form-control @error('seo_canonical_url_en') is-invalid @enderror" value="{{ old('seo_canonical_url_en', $seoEn?->canonical ?? '') }}">
    <small class="form-text text-muted">برای canonical خودکار خالی بگذارید.</small>
    @error('seo_canonical_url_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
