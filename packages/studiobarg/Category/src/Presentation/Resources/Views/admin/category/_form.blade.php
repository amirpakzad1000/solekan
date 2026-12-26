@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@php
    $seoData = $seoData ?? [];
    $locales = (array) config('category.locales', ['fa', 'en']);
    $languageLabels = ['fa' => 'فارسی', 'en' => 'English'];
    $currentParentId = old('parent_id', $category->parent_id ?? $category->parentId ?? '');
    $currentIsActive = old('is_active', $category->is_active ?? $category->isActive ?? true);
    $hasSlugComponent = ($slugPortAvailable ?? false)
        && \Illuminate\Support\Facades\Route::has('admin.slug.check')
        && view()->exists('components.slug-field');
@endphp

<form action="{{ $action }}" method="POST">
    @csrf
    @if(($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <input type="hidden" name="context" value="{{ $context }}">

    <div class="row">
        <div class="col-md-8">
            <ul class="nav nav-tabs" role="tablist">
                @foreach($locales as $code)
                    <li class="nav-item">
                        <a class="nav-link {{ $loop->first ? 'active' : '' }}"
                           data-toggle="tab"
                           href="#lang-{{ $code }}"
                           role="tab">
                            {{ $languageLabels[$code] ?? strtoupper($code) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content border border-top-0 p-3">
                @foreach($locales as $lang)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                         id="lang-{{ $lang }}"
                         role="tabpanel">

                        @if((config('category.admin_layout') ?: 'Category::layouts.standalone') === 'Category::layouts.standalone')
                            <h3>{{ $languageLabels[$lang] ?? strtoupper($lang) }}</h3>
                        @endif
                        <div class="mb-3">
                            <label class="form-label" for="name_{{ $lang }}">{{ __('category::category.category_name') }}</label>
                            <input type="text"
                                   class="form-control"
                                   id="name_{{ $lang }}"
                                   name="translations[{{ $lang }}][name]"
                                   value="{{ old("translations.$lang.name", $category->name[$lang] ?? '') }}">
                        </div>

                        @if($slugPortAvailable ?? false)
                        @if(($method ?? 'POST') !== 'PUT' && $hasSlugComponent)
                            @include('Category::admin.category._slug_field')

                            <small class="form-text text-muted d-block">
                                {{ __('category::category.slug_hint') }}
                            </small>
                        @else
                            <div class="mb-3">
                                <label class="form-label" for="slug_{{ $lang }}">{{ __('category::category.slug') }}</label>
                                <input type="text"
                                       class="form-control @error("translations.$lang.slug") is-invalid @enderror"
                                       id="slug_{{ $lang }}"
                                       name="translations[{{ $lang }}][slug]"
                                       value="{{ old("translations.$lang.slug", $category->slug[$lang] ?? '') }}"
                                       @if($lang !== 'fa') dir="ltr" @endif>

                                @if(($method ?? 'POST') === 'PUT' && empty($category->slug[$lang] ?? null))
                                    <small class="form-text text-warning">
                                        {{ __('category::category.slug_missing_hint') }}
                                    </small>
                                @endif

                                @error("translations.$lang.slug")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                        @endif

                        <div class="mb-3">
                            <label class="form-label" for="description_{{ $lang }}">{{ __('category::category.description') }}</label>
                            <textarea class="form-control"
                                      id="description_{{ $lang }}"
                                      name="translations[{{ $lang }}][description]"
                                      rows="3">{{ old("translations.$lang.description", $category->description[$lang] ?? '') }}</textarea>
                        </div>

                        @if($seoPortAvailable ?? false)
                        <hr>
                        <h6 class="mt-3">{{ __('category::category.seo') }} ({{ strtoupper($lang) }})</h6>

                        <div class="mb-2">
                            <label class="form-label">{{ __('category::category.meta_title') }}</label>
                            <input type="text"
                                   name="translations[{{ $lang }}][meta_title]"
                                   class="form-control"
                                   value="{{ old("translations.$lang.meta_title", $seoData[$lang]['meta_title'] ?? '') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('category::category.meta_description') }}</label>
                            <textarea name="translations[{{ $lang }}][meta_description]"
                                      class="form-control"
                                      rows="2">{{ old("translations.$lang.meta_description", $seoData[$lang]['meta_description'] ?? '') }}</textarea>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <label class="form-label" for="parent_id">{{ __('category::category.parent_category') }}</label>
                    <select class="form-control" id="parent_id" name="parent_id">
                        <option value="">{{ __('category::category.no_parent') }}</option>

                        @php
                            $flatten = function ($nodes, $depth = 0) use (&$flatten) {
                                $result = [];
                                foreach ($nodes as $node) {
                                    $result[] = (object) ['vm' => $node, 'depth' => $depth];
                                    if (!empty($node->children)) {
                                        $result = array_merge($result, $flatten($node->children, $depth + 1));
                                    }
                                }
                                return $result;
                            };

                            $flatCategories = $flatten($parentCategories ?? []);
                        @endphp

                        @foreach($flatCategories as $item)
                            @if(!$category || ($category->id ?? null) !== $item->vm->id)
                                <option value="{{ $item->vm->id }}"
                                        {{ (string) $currentParentId === (string) $item->vm->id ? 'selected' : '' }}>
                                    {{ str_repeat('—', $item->depth) }}
                                    {{ $item->vm->name ?: $item->vm->id }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('category::category.settings') }}</h5>
                </div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               id="is_active"
                               name="is_active"
                               value="1"
                               {{ filter_var($currentIsActive, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">
                            {{ __('category::category.active') }}
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12 d-flex justify-content-between">
            <a href="{{ route(config('category.route_name_prefix', 'admin.category.') . 'index', ['context' => $context]) }}" class="btn btn-secondary">
                {{ __('category::category.back') }}
            </a>
            <button type="submit" class="btn btn-primary">
                {{ __('category::category.save') }}
            </button>
        </div>
    </div>
</form>
