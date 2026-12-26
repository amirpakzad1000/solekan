@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @method($method)

    @php
        $supportedLocales = (array) config('tag.locales', ['fa', 'en']);
        $localeLabels = ['fa' => 'فارسی', 'en' => 'English'];
        $languages = [];
        foreach ($supportedLocales as $loc) {
            $languages[(string) $loc] = $localeLabels[(string) $loc] ?? strtoupper((string) $loc);
        }

        $getTranslation = function (string $lang, string $field) use ($tag): string {
            if (!$tag) {
                return '';
            }
            $translations = $tag->getTranslations();
            if (!isset($translations[$lang])) {
                return '';
            }
            $t = $translations[$lang];

            return match ($field) {
                'name'            => (string) ($t->name ?? ''),
                'description'     => (string) ($t->description ?? ''),
                'seo_title'       => (string) ($t->seoTitle ?? $t->seo_title ?? ''),
                'seo_description' => (string) ($t->seoDescription ?? $t->seo_description ?? ''),
                default           => '',
            };
        };

        $slugEnabled = !app(\Studiobarg\Tag\Domain\Ports\TagSlugPortInterface::class) instanceof \Studiobarg\Tag\Infrastructure\Adapters\NullTagSlugAdapter;
        $hasSlugComponent = \Illuminate\Support\Facades\Blade::getClassComponentAliases()['slug-field'] ?? view()->exists('components.slug-field');
        $hasSlugCheckRoute = \Illuminate\Support\Facades\Route::has('admin.slug.check');
    @endphp

    <div class="row mb-3">
        <div class="col-12">
            <div class="card bg-light border">
                <div class="card-body py-3 px-4">
                    <h6 class="fw-bold mb-3 text-primary d-flex align-items-center">
                        <i class="bi bi-translate me-2"></i> {{ __('tag::tag.title') }} (دوزبانه)
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold">نام فارسی (Persian Name) <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control @error('translations.fa.name') is-invalid @enderror @error('name_fa') is-invalid @enderror"
                                   id="name_fa"
                                   name="translations[fa][name]"
                                   value="{{ old('translations.fa.name', old('name_fa', $getTranslation('fa', 'name'))) }}"
                                   dir="rtl"
                                   placeholder="مثلاً: طراحی وب">
                            @error('translations.fa.name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @error('name_fa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold">نام انگلیسی (English Name)</label>
                            <input type="text"
                                   class="form-control @error('translations.en.name') is-invalid @enderror @error('name_en') is-invalid @enderror"
                                   id="name_en"
                                   name="translations[en][name]"
                                   value="{{ old('translations.en.name', old('name_en', $getTranslation('en', 'name'))) }}"
                                   dir="ltr"
                                   placeholder="e.g. Web Design">
                            @error('translations.en.name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @error('name_en')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <ul class="nav nav-tabs" role="tablist">
                @foreach($languages as $code => $label)
                    <li class="nav-item">
                        <a class="nav-link {{ $loop->first ? 'active' : '' }}"
                           data-bs-toggle="tab"
                           data-toggle="tab"
                           href="#lang-{{ $code }}"
                           role="tab">
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content border border-top-0 p-3">
                @foreach($languages as $lang => $label)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                         id="lang-{{ $lang }}"
                         role="tabpanel">

                        @if(!in_array($lang, ['fa', 'en'], true))
                            <div class="mb-3">
                                <label class="form-label">{{ __('tag::tag.tag_name') }} ({{ $label }})</label>
                                <input type="text"
                                       class="form-control @if(isset($errors)) @error("translations.$lang.name") is-invalid @enderror @endif"
                                       id="name_{{ $lang }}"
                                       name="translations[{{ $lang }}][name]"
                                       value="{{ old("translations.$lang.name", $getTranslation($lang, 'name')) }}">
                                @if(isset($errors))
                                    @error("translations.$lang.name")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        @endif

                        @if($slugEnabled)
                        @if(($method ?? 'POST') !== 'PUT' && $hasSlugComponent && $hasSlugCheckRoute)
                            {{-- Optional host component: defer resolution until rendering. --}}
                            <x-dynamic-component component="slug-field"
                                    :id="'slug_' . $lang"
                                    :name="'translations[' . $lang . '][slug]'"
                                    :title-field-id="'name_' . $lang"
                                    :base-url="$lang === 'fa' ? url('/tags/') . '/' : url('/' . $lang . '/tags/') . '/'"
                                    :unique-check-url="route('admin.slug.check', ['entity_type' => 'tag', 'lang' => $lang])" />
                            <small class="form-text text-muted d-block mt-1">
                                {{ __('tag::tag.slug_auto_hint') }}
                            </small>
                        @else
                            <div class="mb-3">
                                <label class="form-label">{{ __('tag::tag.slug') }} ({{ $label }})</label>
                                @php $currentSlug = $tagSlugs[$lang] ?? null; @endphp
                                <input type="text"
                                       class="form-control @if(isset($errors)) @error("translations.$lang.slug") is-invalid @enderror @endif"
                                       name="translations[{{ $lang }}][slug]"
                                       value="{{ old("translations.$lang.slug", $currentSlug) }}"
                                       dir="{{ $lang === 'fa' ? 'rtl' : 'ltr' }}">
                                @if(($method ?? 'POST') === 'PUT' && empty($currentSlug))
                                    <small class="form-text text-warning mt-1">
                                        {{ __('tag::tag.slug_missing_hint') }}
                                    </small>
                                @endif
                                @if(isset($errors))
                                    @error("translations.$lang.slug")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        @endif
                        @endif

                        <div class="mb-3 mt-3">
                            <label class="form-label">{{ __('tag::tag.description') }}</label>
                            <textarea class="form-control"
                                      name="translations[{{ $lang }}][description]"
                                      rows="3">{{ old("translations.$lang.description", $getTranslation($lang, 'description')) }}</textarea>
                        </div>

                        <hr>
                        <h6 class="mt-3">SEO ({{ strtoupper($lang) }})</h6>

                        <div class="mb-2">
                            <label class="form-label">{{ __('tag::tag.meta_title') }}</label>
                            <input type="text"
                                   name="translations[{{ $lang }}][seo_title]"
                                   class="form-control"
                                   value="{{ old("translations.$lang.seo_title", $getTranslation($lang, 'seo_title')) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('tag::tag.meta_description') }}</label>
                            <textarea name="translations[{{ $lang }}][seo_description]"
                                      class="form-control"
                                      rows="2">{{ old("translations.$lang.seo_description", $getTranslation($lang, 'seo_description')) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('tag::tag.guide') }}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">{{ __('tag::tag.guide_text_1') }}</p>
                    <p class="text-muted small">{{ __('tag::tag.guide_text_2') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12 d-flex justify-content-between">
            <a href="{{ route((string) config('tag.route_name_prefix', 'admin.') . 'tags.index') }}" class="btn btn-secondary">
                {{ __('tag::tag.back') }}
            </a>
            <button type="submit" class="btn btn-primary">
                {{ __('tag::tag.save') }}
            </button>
        </div>
    </div>
</form>
