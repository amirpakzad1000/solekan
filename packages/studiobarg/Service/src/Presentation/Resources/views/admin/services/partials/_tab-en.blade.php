<div class="tab-pane fade" id="en_tab">

    <div class="pd-20">

        <div class="card">

            <div class="card-header">
                <strong>English Service Translation</strong>
            </div>

            <div class="card-body">

                <div class="form-group">
                    <label for="title_en">عنوان (انگلیسی)</label>
                    <input type="text"
                           name="translations[en][title]"
                           id="title_en"
                           class="form-control @error('translations.en.title') is-invalid @enderror"
                           value="{{ old('translations.en.title', $service->translations->where('locale', 'en')->first()->title ?? '') }}">
                    @error('translations.en.title')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="slug_en">نامک (انگلیسی)</label>
                    <input type="text"
                           name="translations[en][slug]"
                           id="slug_en"
                           class="form-control @error('translations.en.slug') is-invalid @enderror"
                           value="{{ old('translations.en.slug', $service->slug_en ?? $service->getSlugForLocale('en') ?? '') }}">
                    @error('translations.en.slug')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="short_description">توضیحات کوتاه (انگلیسی)</label>
                    <textarea name="translations[en][short_description]" id="short_description_en"
                              class="form-control @error('translations.en.short_description') is-invalid @enderror">
                        {{ old('translations.en.short_description', $service->translations->where('locale', 'en')->first()->short_description ?? '') }}
                    </textarea>
                    @error('translations.en.slug')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="description_en">توضیحات (انگلیسی)</label>
                    @php
                        $enDescription = old('translations.en.description', $service->translations->where('locale', 'en')->first()->description ?? '');
                        if (is_array($enDescription)) {
                            $enDescription = json_encode($enDescription, JSON_UNESCAPED_UNICODE);
                        }
                    @endphp
                    <input type="hidden"
                           name="translations[en][description]"
                           id="description_en"
                           value="{{ $enDescription }}">
                    <div id="service-description-en-editor"
                         class="service-editorjs-en"
                         data-media-upload-url="{{ route('admin.media.upload.store') }}"
                         style="width: 100%;"></div>
                    <div class="d-flex justify-content-between mt-1">
                        <small class="text-muted">Character count (EN)</small>
                        <small class="text-muted"><strong id="service-description-en-char-counter">0</strong></small>
                    </div>
                    @error('translations.en.description')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                @php
                    $seoEn = $service->relationLoaded('seoMetas')
                        ? $service->seoMetas->firstWhere('locale', 'en')
                        : ($service->exists ? $service->seoMetas()->where('locale', 'en')->first() : null);
                @endphp

                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" class="form-control"
                           name="seo[en][meta_title]"
                           value="{{ old('seo.en.meta_title', old('seo.meta_title_en', $seoEn?->meta_title)) }}">
                </div>

                <div class="form-group">
                    <label>Meta Description</label>
                    <textarea name="seo[en][meta_description]" class="form-control">{{ old('seo.en.meta_description', old('seo.meta_description_en', $seoEn?->meta_description)) }}</textarea>
                </div>
                <div class="form-group">
                    <label>Meta keywords</label>
                    <textarea name="seo[en][meta_keywords]" class="form-control">{{ old('seo.en.meta_keywords', old('seo.meta_keywords_en', is_array($seoEn?->meta_keywords) ? implode(', ', $seoEn->meta_keywords) : ($seoEn?->meta_keywords ?? ''))) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Meta slug</label>
                    <input type="text"
                           name="seo[en][slug]" class="form-control"
                           value="{{ old('seo.en.slug', old('seo.slug_en', $seoEn?->slug)) }}">
                </div>

                <div class="form-group">
                    <label>Meta robots</label>
                    <select name="seo[en][robots]" class="form-control">
                        <option value="index,follow" @selected(old('seo.en.robots', $seoEn?->robots ?? 'index,follow') === 'index,follow')>
                            Index, Follow
                        </option>
                        <option value="noindex,nofollow" @selected(old('seo.en.robots', $seoEn?->robots) === 'noindex,nofollow')>
                            NoIndex, NoFollow
                        </option>
                    </select>
                </div>
            </div>
        </div>

    </div>
</div>
