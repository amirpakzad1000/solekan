<div class="tab-pane fade show active" id="fa_tab">
    <div class="pd-20">

        <div class="card">
            <div class="card-header">
                <strong>ترجمه فارسی سرویس</strong>
            </div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="title_fa">عنوان (فارسی) <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="translations[fa][title]"
                                   id="title_fa"
                                   class="form-control @error('translations.fa.title') is-invalid @enderror"
                                   value="{{ old('translations.fa.title', $service->translations->where('locale', 'fa')->first()->title ?? '') }}"
                                   required>
                            @error('translations.fa.title')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="slug_fa">نامک (فارسی)</label>
                            <input type="text"
                                   name="translations[fa][slug]"
                                   id="slug_fa"
                                   class="form-control @error('translations.fa.slug') is-invalid @enderror"
                                   value="{{ old('translations.fa.slug', $service->slug_fa ?? $service->getSlugForLocale('fa') ?? '') }}">
                            @error('translations.fa.slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                </div>
                <div class="form-group">
                    <label for="slug_fa">توضیحات کوتاه (فارسی) <span class="text-danger">*</span></label>
                    <textarea name="translations[fa][short_description]" id="short_description_fa"
                              class="form-control @error('translations.fa.short_description') is-invalid @enderror">
                        {{ old('translations.fa.short_description', $service->translations->where('locale', 'fa')->first()->short_description ?? '') }}
                    </textarea>
                    @error('translations.fa.slug')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="description_fa">توضیحات (فارسی) <span class="text-danger">*</span></label>
                    @php
                        $faDescription = old('translations.fa.description', $service->translations->where('locale', 'fa')->first()->description ?? '');
                        if (is_array($faDescription)) {
                            $faDescription = json_encode($faDescription, JSON_UNESCAPED_UNICODE);
                        }
                    @endphp
                    <input type="hidden"
                           name="translations[fa][description]"
                           id="description_fa"
                           value="{{ $faDescription }}">
                    <div id="service-description-fa-editor"
                         class="service-editorjs-fa"
                         data-media-upload-url="{{ route('admin.media.upload.store') }}"
                         style="width: 100%;"></div>
                    <div class="d-flex justify-content-between mt-1">
                        <small class="text-muted">تعداد حروف محتوا</small>
                        <small class="text-muted"><strong id="service-description-fa-char-counter">0</strong></small>
                    </div>
                    @error('translations.fa.description')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                @php
                    $seoFa = $service->relationLoaded('seoMetas')
                        ? $service->seoMetas->firstWhere('locale', 'fa')
                        : ($service->relationLoaded('seoMeta') ? $service->seoMeta : ($service->exists ? $service->seoMetas()->where('locale', 'fa')->first() : null));
                @endphp

                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="seo[fa][meta_title]" class="form-control"
                           value="{{ old('seo.fa.meta_title', old('seo.meta_title_fa', $seoFa?->meta_title)) }}">
                </div>

                <div class="form-group">
                    <label>Meta Description</label>
                    <textarea name="seo[fa][meta_description]" class="form-control">{{ old('seo.fa.meta_description', old('seo.meta_description_fa', $seoFa?->meta_description)) }}</textarea>
                </div>
                <div class="form-group">
                    <label>Meta keywords</label>
                    <textarea name="seo[fa][meta_keywords]" class="form-control">{{ old('seo.fa.meta_keywords', old('seo.meta_keywords_fa', is_array($seoFa?->meta_keywords) ? implode(', ', $seoFa->meta_keywords) : ($seoFa?->meta_keywords ?? ''))) }}</textarea>
                </div>
                <div class="form-group">
                    <label>Meta Slug</label>
                    <input type="text" class="form-control"
                           name="seo[fa][slug]"
                           value="{{ old('seo.fa.slug', old('seo.slug_fa', $seoFa?->slug)) }}">
                </div>

                <div class="form-group">
                    <label>Meta robots</label>
                    <select name="seo[fa][robots]" class="form-control">
                        <option value="index,follow" @selected(old('seo.fa.robots', old('seo.robots', $seoFa?->robots ?? 'index,follow')) === 'index,follow')>
                            Index, Follow
                        </option>
                        <option value="noindex,nofollow" @selected(old('seo.fa.robots', old('seo.robots', $seoFa?->robots)) === 'noindex,nofollow')>
                            NoIndex, NoFollow
                        </option>
                    </select>
                </div>
            </div>

        </div>

    </div>
</div>
