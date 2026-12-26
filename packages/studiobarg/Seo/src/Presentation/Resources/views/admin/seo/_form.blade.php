@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form action="{{ $action }}" method="POST" id="seoForm">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">اطلاعات پایه</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="seoable_id" class="form-label">Seoable ID <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('seoable_id') is-invalid @enderror"
                               id="seoable_id"
                               name="seoable_id"
                               value="{{ old('seoable_id', $seoMeta['seoable_id'] ?? '') }}"
                               required>
                        @error('seoable_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="seoable_type" class="form-label">Seoable Type <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('seoable_type') is-invalid @enderror"
                               id="seoable_type"
                               name="seoable_type"
                               value="{{ old('seoable_type', $seoMeta['seoable_type'] ?? '') }}"
                               required>
                        @error('seoable_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="context" class="form-label">Context <span class="text-danger">*</span></label>
                        <select class="form-control @error('context') is-invalid @enderror"
                                id="context"
                                name="context"
                                required>
                            <option value="">انتخاب کنید</option>
                            @foreach($contexts as $context)
                                <option value="{{ $context->value }}"
                                        {{ old('context', $seoMeta['context'] ?? '') === $context->value ? 'selected' : '' }}>
                                    {{ $context->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('context')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="locale">Locale</label>
                        @if($method === 'POST')
                            <select class="form-control" id="locale" name="locale">
                                @foreach((array) config('seo.locales', []) as $locale)
                                    <option value="{{ $locale }}" @selected(old('locale', config('seo.default_locale')) === $locale)>{{ $locale }}</option>
                                @endforeach
                            </select>
                        @else
                            <input class="form-control" id="locale" value="{{ $seoMeta['locale'] ?? '' }}" readonly>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="slug" class="form-label">Slug <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('slug') is-invalid @enderror"
                               id="slug"
                               name="slug"
                               value="{{ old('slug', $seoMeta['slug'] ?? '') }}"
                               required>
                        @error('slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Meta Tags</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="meta_title" class="form-label">Meta Title</label>
                        <input type="text"
                               class="form-control @error('meta_title') is-invalid @enderror"
                               id="meta_title"
                               name="meta_title"
                               value="{{ old('meta_title', $seoMeta['meta_title'] ?? '') }}"
                               maxlength="60">
                        <small class="form-text text-muted">
                            <span id="title_length">0</span>/60 کاراکتر (توصیه: 50-60)
                        </small>
                        @error('meta_title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="meta_description" class="form-label">Meta Description</label>
                        <textarea class="form-control @error('meta_description') is-invalid @enderror"
                                  id="meta_description"
                                  name="meta_description"
                                  rows="3"
                                  maxlength="160">{{ old('meta_description', $seoMeta['meta_description'] ?? '') }}</textarea>
                        <small class="form-text text-muted">
                            <span id="desc_length">0</span>/160 کاراکتر (توصیه: 150-160)
                        </small>
                        @error('meta_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="meta_keywords" class="form-label">Meta Keywords (جدا شده با کاما)</label>
                        <input type="text"
                               class="form-control @error('meta_keywords') is-invalid @enderror"
                               id="meta_keywords"
                               name="meta_keywords"
                               value="{{ old('meta_keywords', is_array($seoMeta['meta_keywords'] ?? null) ? implode(', ', $seoMeta['meta_keywords']) : '') }}">
                        @error('meta_keywords')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">SERP Preview</h5>
                </div>
                <div class="card-body">
                    <div class="border rounded p-3 bg-light">
                        <div class="text-primary mb-1" id="serp_title" style="font-size: 18px; line-height: 1.3;">
                            {{ $seoMeta['meta_title'] ?? 'عنوان صفحه' }}
                        </div>
                        <div class="text-success mb-1" id="serp_url" style="font-size: 14px;">
                            {{ config('app.url') }}/<span id="serp_slug">{{ $seoMeta['slug'] ?? 'slug' }}</span>
                        </div>
                        <div class="text-muted" id="serp_description" style="font-size: 14px; line-height: 1.4;">
                            {{ $seoMeta['meta_description'] ?? 'توضیحات صفحه' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">تنظیمات</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="canonical" class="form-label">Canonical URL</label>
                        <input type="url"
                               class="form-control @error('canonical') is-invalid @enderror"
                               id="canonical"
                               name="canonical"
                               value="{{ old('canonical', $seoMeta['canonical'] ?? '') }}">
                        @error('canonical')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="robots" class="form-label">Robots</label>
                        <select class="form-control @error('robots') is-invalid @enderror"
                                id="robots"
                                name="robots">
                            <option value="index,follow" {{ old('robots', $seoMeta['robots'] ?? 'index,follow') === 'index,follow' ? 'selected' : '' }}>index, follow</option>
                            <option value="index,nofollow" {{ old('robots', $seoMeta['robots'] ?? '') === 'index,nofollow' ? 'selected' : '' }}>index, nofollow</option>
                            <option value="noindex,follow" {{ old('robots', $seoMeta['robots'] ?? '') === 'noindex,follow' ? 'selected' : '' }}>noindex, follow</option>
                            <option value="noindex,nofollow" {{ old('robots', $seoMeta['robots'] ?? '') === 'noindex,nofollow' ? 'selected' : '' }}>noindex, nofollow</option>
                        </select>
                        @error('robots')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="schema_type" class="form-label">Schema Type</label>
                        <select class="form-control @error('schema_type') is-invalid @enderror"
                                id="schema_type"
                                name="schema_type">
                            <option value="">None</option>
                            <option value="product" {{ old('schema_type', $seoMeta['schema_type'] ?? '') === 'product' ? 'selected' : '' }}>Product</option>
                            <option value="article" {{ old('schema_type', $seoMeta['schema_type'] ?? '') === 'article' ? 'selected' : '' }}>Article</option>
                            <option value="brand" {{ old('schema_type', $seoMeta['schema_type'] ?? '') === 'brand' ? 'selected' : '' }}>Brand</option>
                            <option value="category" {{ old('schema_type', $seoMeta['schema_type'] ?? '') === 'category' ? 'selected' : '' }}>Category</option>
                            <option value="breadcrumb" {{ old('schema_type', $seoMeta['schema_type'] ?? '') === 'breadcrumb' ? 'selected' : '' }}>Breadcrumb</option>
                        </select>
                        @error('schema_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="sitemap_priority" class="form-label">Sitemap Priority</label>
                        <input type="number"
                               class="form-control @error('sitemap_priority') is-invalid @enderror"
                               id="sitemap_priority"
                               name="sitemap_priority"
                               value="{{ old('sitemap_priority', $seoMeta['sitemap_priority'] ?? 0.5) }}"
                               min="0"
                               max="1"
                               step="0.1">
                        @error('sitemap_priority')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="sitemap_changefreq" class="form-label">Sitemap Change Frequency</label>
                        <select class="form-control @error('sitemap_changefreq') is-invalid @enderror"
                                id="sitemap_changefreq"
                                name="sitemap_changefreq">
                            <option value="always" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'always' ? 'selected' : '' }}>always</option>
                            <option value="hourly" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'hourly' ? 'selected' : '' }}>hourly</option>
                            <option value="daily" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'daily' ? 'selected' : '' }}>daily</option>
                            <option value="weekly" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'weekly' ? 'selected' : '' }}>weekly</option>
                            <option value="monthly" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'monthly' ? 'selected' : '' }}>monthly</option>
                            <option value="yearly" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'yearly' ? 'selected' : '' }}>yearly</option>
                            <option value="never" {{ old('sitemap_changefreq', $seoMeta['sitemap_changefreq'] ?? 'weekly') === 'never' ? 'selected' : '' }}>never</option>
                        </select>
                        @error('sitemap_changefreq')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="is_active"
                                   name="is_active"
                                   value="1"
                                   {{ old('is_active', $seoMeta['is_active'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label mr-3" for="is_active">
                                فعال
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="d-flex justify-content-between">
                <a href="{{ route(config('seo.route_name_prefix', 'admin.seo.') . 'index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-right"></i> بازگشت
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> ذخیره
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const titleInput = document.getElementById('meta_title');
        const descInput = document.getElementById('meta_description');
        const slugInput = document.getElementById('slug');
        const titleLength = document.getElementById('title_length');
        const descLength = document.getElementById('desc_length');
        const serpTitle = document.getElementById('serp_title');
        const serpDesc = document.getElementById('serp_description');
        const serpSlug = document.getElementById('serp_slug');

        function updateLengths() {
            if (titleInput) {
                titleLength.textContent = titleInput.value.length;
                serpTitle.textContent = titleInput.value || 'عنوان صفحه';
            }
            if (descInput) {
                descLength.textContent = descInput.value.length;
                serpDesc.textContent = descInput.value || 'توضیحات صفحه';
            }
            if (slugInput) {
                serpSlug.textContent = slugInput.value || 'slug';
            }
        }

        if (titleInput) {
            titleInput.addEventListener('input', updateLengths);
        }
        if (descInput) {
            descInput.addEventListener('input', updateLengths);
        }
        if (slugInput) {
            slugInput.addEventListener('input', updateLengths);
        }

        updateLengths();
    });
</script>
@endpush


