{{--
|--------------------------------------------------------------------------
| <x-media-selector> — WordPress-style Media Manager Component
|--------------------------------------------------------------------------
| SOLID, reusable across all modules. Decoupled from Article or any entity.
| Supports both Single Selection and Multiple / Gallery Selection.
|
| Props:
|   name         (string)        – hidden input name submitted with the form
|   id           (string|null)   – explicit instanceId (auto-generated if null)
|   value        (string|null)   – pre-selected media ID (single mode)
|   previewUrl   (string|null)   – preview image URL for pre-selected value
|   label        (string|null)   – visible label above the trigger
|   collection   (string)        – default upload collection ('default')
|   buttonText   (string)        – trigger placeholder text
|   accept       (string)        – dropzone accepted file types ('image/*')
|   type         (string)        – default type filter: 'image', 'video', 'all'
|   multiple     (bool)          – enable gallery / multi-file selection mode (default: false)
|   values       (array)         – array of pre-selected media IDs in multiple mode
|   previews     (array)         – array of preview items [{id, url, name, ...}] in multiple mode
|   max          (int|null)      – maximum allowed selection count in multiple mode
|
| Architecture:
|   - Modal HTML pushed to @stack('media-modals') → renders in foot-page.blade.php
|     at the root level of <body>, completely avoiding stacking context bugs.
|   - JS pushed to @stack('js') → runs AFTER jQuery and Bootstrap 4 are loaded.
|   - Dropzone autoDiscover disabled; uses custom class to avoid auto-attachment crashes.
|   - API routes use ['web', 'auth'] so session cookies authenticate seamlessly.
--}}

@props([
    'name',
    'id'          => null,
    'value'       => null,
    'previewUrl'  => null,
    'label'       => null,
    'collection'  => 'default',
    'buttonText'  => 'انتخاب یا بارگذاری رسانه',
    'accept'      => 'image/*',
    'type'        => 'image',
    'multiple'    => false,
    'values'      => [],
    'previews'    => [],
    'max'         => null,
])

@php
    $isMultiple        = filter_var($multiple, FILTER_VALIDATE_BOOLEAN);
    $instanceId        = $id ?? 'msp_' . \Illuminate\Support\Str::slug($name, '_') . '_' . \Illuminate\Support\Str::random(6);
    $rawInitial        = old($name, $value);
    $initialValue      = is_array($rawInitial) ? null : ($rawInitial ? (string) $rawInitial : null);
    $initialValues     = (array) old($name, $values ?: ($value ? (is_array($value) ? $value : [$value]) : []));
    $initialPreviews   = $previews ?: [];

    // Type filter initial value mapping
    $typeFilterMap     = ['image' => 'image/', 'video' => 'video/', 'all' => ''];
    $defaultTypeFilter = $typeFilterMap[$type] ?? 'image/';
@endphp

{{-- ============================================================ --}}
{{-- INLINE TRIGGER (renders inside the form at the right place) --}}
{{-- ============================================================ --}}
<div class="media-selector-component" id="{{ $instanceId }}_wrapper" data-instance="{{ $instanceId }}" data-input-name="{{ $name }}">

    @if($label)
        <label class="font-weight-bold font-14 mb-2 d-block text-dark">{{ $label }}</label>
    @endif

    @if($isMultiple)
        {{-- ── MULTIPLE / GALLERY SELECTION MODE ── --}}
        <div class="media-selector-gallery-wrap" id="{{ $instanceId }}_gallery_wrap">
            {{-- Hidden inputs container for form submission --}}
            <div id="{{ $instanceId }}_inputs_container">
                @foreach($initialValues as $val)
                    @if($val)
                        <input type="hidden" name="{{ $name }}[]" value="{{ $val }}" data-media-id="{{ $val }}">
                    @endif
                @endforeach
            </div>

            {{-- Gallery Cards Grid --}}
            <div class="d-flex flex-wrap align-items-center mb-2" id="{{ $instanceId }}_gallery_grid" style="gap:10px;">
                @foreach($initialPreviews as $prev)
                    @php
                        $pId   = is_array($prev) ? ($prev['id'] ?? '') : ($prev->id ?? '');
                        $pUrl  = is_array($prev) ? ($prev['url'] ?? $prev['preview_url'] ?? '') : ($prev->url ?? $prev->preview_url ?? '');
                        $pName = is_array($prev) ? ($prev['file_name'] ?? $prev['name'] ?? '') : ($prev->file_name ?? $prev->name ?? '');
                    @endphp
                    @if($pId && $pUrl)
                        <div class="gallery-preview-card position-relative rounded overflow-hidden shadow-sm"
                             id="{{ $instanceId }}_gal_card_{{ $pId }}"
                             data-media-id="{{ $pId }}"
                             data-url="{{ $pUrl }}"
                             data-name="{{ $pName }}"
                             style="width:105px;height:105px;border:1px solid #ced4da;background:#fff;flex-shrink:0;">
                            <img src="{{ $pUrl }}" alt="{{ $pName }}" style="width:100%;height:100%;display:block;">
                            <button type="button"
                                    class="btn btn-danger btn-xs position-absolute rounded-circle p-0"
                                    style="top:4px;right:4px;width:22px;height:22px;line-height:20px;text-align:center;font-size:13px;opacity:.9;z-index:2;"
                                    data-ms-action="remove"
                                    data-media-id="{{ $pId }}"
                                    title="حذف این تصویر">
                                &times;
                            </button>
                        </div>
                    @endif
                @endforeach

                {{-- Add Image Tile --}}
                <div class="gallery-add-tile rounded d-flex flex-column align-items-center justify-content-center text-primary"
                     id="{{ $instanceId }}_add_tile"
                     style="width:105px;height:105px;border:2px dashed #007bff;background:#f8fbff;cursor:pointer;transition:all .15s ease;flex-shrink:0;"
                     data-ms-action="open"
                     onmouseover="this.style.background='#eef5fc';this.style.borderColor='#0056b3';"
                     onmouseout="this.style.background='#f8fbff';this.style.borderColor='#007bff';"
                     title="{{ $buttonText }}">
                    <i class="dw dw-add fa-2x mb-1 text-primary"></i>
                    <span class="font-11 font-weight-bold text-primary">افزودن تصویر</span>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mt-1">
                <small class="text-muted font-12" id="{{ $instanceId }}_gallery_count">
                    {{ count($initialValues) > 0 ? count($initialValues) . ' تصویر در گالری' : 'هیچ تصویری در گالری وجود ندارد.' }}
                    @if($max)
                        (حداکثر {{ $max }} تصویر)
                    @endif
                </small>
                <button type="button"
                        class="btn btn-link btn-xs text-danger p-0 font-11 {{ count($initialValues) > 0 ? '' : 'd-none' }}"
                        id="{{ $instanceId }}_gallery_clear_btn"
                        data-ms-action="clear">
                    پاک‌سازی کل گالری
                </button>
            </div>
        </div>
    @else
        {{-- ── SINGLE SELECTION MODE ── --}}
        {{-- Hidden input: submitted with parent form --}}
        <input type="hidden"
               name="{{ $name }}"
               id="{{ $instanceId }}_input"
               value="{{ $initialValue }}">

        {{-- Filled State (a media is already selected) --}}
        <div id="{{ $instanceId }}_filled_state"
             class="{{ ($initialValue || $previewUrl) ? '' : 'd-none' }}"
             style="background:#fff; border:1px solid #dee2e6; border-radius:8px; padding:12px 15px; margin-bottom:4px;">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center" style="gap:14px; overflow:hidden; flex:1;">
                    <div style="width:70px;height:70px;border-radius:6px;overflow:hidden;background:#f8f9fa;border:1px solid #e9ecef;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                        <img id="{{ $instanceId }}_preview_img"
                             src="{{ $previewUrl ?? '' }}"
                             alt=""
                             style="width:100%;height:100%;"
                             onerror="this.onerror=null; this.src='/vendors/images/img2.jpg';">
                        <i id="{{ $instanceId }}_preview_icon" class="dw dw-file fa-2x text-muted d-none"></i>
                    </div>
                    <div style="overflow:hidden;">
                        <div id="{{ $instanceId }}_preview_name"
                             class="font-14 font-weight-bold text-blue mb-1 text-truncate"
                             style="max-width:260px;">
                            {{ $initialValue ? 'رسانه انتخاب‌شده' : '' }}
                        </div>
                        <small id="{{ $instanceId }}_preview_meta" class="text-muted d-block font-12">
                            {{ $initialValue ? 'شناسه: ' . $initialValue : '' }}
                        </small>
                    </div>
                </div>
                <div class="btn-group btn-group-sm ml-2">
                    <button type="button"
                            class="btn btn-outline-primary"
                            data-ms-action="open">
                        <i class="dw dw-edit2 mr-1"></i> تغییر
                    </button>
                    <button type="button"
                            class="btn btn-outline-danger"
                            data-ms-action="clear">
                        <i class="dw dw-delete-3"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Empty / Placeholder State --}}
        <div id="{{ $instanceId }}_empty_state"
             class="media-selector-placeholder text-center {{ ($initialValue || $previewUrl) ? 'd-none' : '' }}"
             style="border:2px dashed #007bff;border-radius:8px;cursor:pointer;background:#fbfdff;padding:28px 20px;transition:all .2s ease;"
             data-ms-action="open"
             onmouseover="this.style.background='#f0f7ff';this.style.borderColor='#0056b3'"
             onmouseout="this.style.background='#fbfdff';this.style.borderColor='#007bff'">
            <i class="dw dw-picture-1 fa-3x text-primary mb-2 d-block"></i>
            <div class="font-14 font-weight-bold text-blue mb-1">{{ $buttonText }}</div>
            <small class="text-muted font-12">برای باز کردن کتابخانه رسانه و بارگذاری پرونده کلیک کنید</small>
        </div>
    @endif

    @error($name)
        <div class="invalid-feedback d-block mt-1 font-12">{{ $message }}</div>
    @enderror
</div>


{{-- ============================================================ --}}
{{-- MODAL — pushed to @stack('media-modals') in foot-page.blade --}}
{{-- Lives at document.body level; zero z-index / backdrop issues --}}
{{-- ============================================================ --}}
@push('media-modals')
<div class="modal fade bs-example-modal-lg"
     id="{{ $instanceId }}_modal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="{{ $instanceId }}_modal_label"
     aria-hidden="true"
     data-backdrop="true"
     data-keyboard="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"
         role="document"
         style="max-width:95vw;width:1200px;margin:auto;">
        <div class="modal-content shadow-lg border-0"
             style="height:88vh;max-height:860px;border-radius:10px;display:flex;flex-direction:column;overflow:hidden;">

            {{-- ── Modal Header ── --}}
            <div class="modal-header py-2 px-3 border-bottom bg-light d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap:12px;">
                    <h5 class="modal-title font-16 font-weight-bold text-blue mb-0" id="{{ $instanceId }}_modal_label">
                        <i class="dw dw-picture-1 mr-1"></i> گزینش و مدیریت رسانه (مشابه وردپرس)
                    </h5>
                    <ul class="nav nav-pills mb-0" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active py-1 px-3 font-13 font-weight-bold"
                               id="{{ $instanceId }}_tab_library_btn"
                               data-toggle="pill"
                               href="#{{ $instanceId }}_pane_library"
                               role="tab">
                                <i class="dw dw-folder-1 mr-1"></i> کتابخانه پرونده‌ها
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link py-1 px-3 font-13 font-weight-bold"
                               id="{{ $instanceId }}_tab_upload_btn"
                               data-toggle="pill"
                               href="#{{ $instanceId }}_pane_upload"
                               role="tab">
                                <i class="dw dw-upload1 mr-1"></i> بارگذاری پرونده جدید
                            </a>
                        </li>
                    </ul>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true"
                        style="font-size:26px;font-weight:300;margin:0;">×</button>
            </div>

            {{-- ── Modal Body: Tab Panes ── --}}
            <div class="modal-body p-0 tab-content" style="flex:1;overflow:hidden;background:#fff;">

                {{-- Tab 1: Media Library --}}
                <div class="tab-pane fade show active h-100"
                     id="{{ $instanceId }}_pane_library"
                     role="tabpanel">
                    <div class="d-flex flex-column h-100">

                        {{-- Toolbar: Filters + Search --}}
                        <div class="px-3 py-2 border-bottom bg-light d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
                            <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
                                {{-- Type Filter --}}
                                <select class="custom-select custom-select-sm" id="{{ $instanceId }}_type_filter" style="width:155px;">
                                    <option value="image/" {{ $defaultTypeFilter === 'image/' ? 'selected' : '' }}>تصاویر (Images)</option>
                                    <option value="" {{ $defaultTypeFilter === '' ? 'selected' : '' }}>همه پرونده‌ها</option>
                                    <option value="video/" {{ $defaultTypeFilter === 'video/' ? 'selected' : '' }}>ویدیوها</option>
                                    <option value="application/">اسناد</option>
                                </select>

                                {{-- Collection Filter --}}
                                <select class="custom-select custom-select-sm" id="{{ $instanceId }}_collection_filter" style="width:185px;">
                                    <option value="" selected>همه رسانه‌ها (آرشیو کامل)</option>
                                    @if($collection !== 'default')
                                        <option value="{{ $collection }}">مجموعه فعلی ({{ $collection }})</option>
                                    @endif
                                    <option value="thumbnail">تصاویر شاخص (thumbnail)</option>
                                    <option value="featured_image">تصاویر ویژه (featured_image)</option>
                                    <option value="articles">مقالات (articles)</option>
                                    <option value="services">خدمات (services)</option>
                                    <option value="gallery">گالری (gallery)</option>
                                    <option value="banner">بنرها (banner)</option>
                                    <option value="hero">هیرو (hero)</option>
                                </select>

                                {{-- Search --}}
                                <div class="input-group input-group-sm mb-0" style="width:220px;">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white"><i class="dw dw-search2"></i></span>
                                    </div>
                                    <input type="text"
                                           class="form-control"
                                           id="{{ $instanceId }}_search_input"
                                           placeholder="جستجو نام یا متن سئو...">
                                </div>

                                {{-- Refresh --}}
                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        id="{{ $instanceId }}_refresh_btn"
                                        title="تازه‌سازی لیست">
                                    <i class="dw dw-refresh1"></i>
                                </button>
                            </div>

                            <div class="text-muted font-12" id="{{ $instanceId }}_total_count">
                                در حال دریافت...
                            </div>
                        </div>

                        {{-- Main Media Area: Grid (left) + Sidebar (right) --}}
                        <div class="d-flex flex-row flex-grow-1" style="overflow:hidden;">

                            {{-- Grid Container --}}
                            <div class="col-lg-8 col-md-7 p-3 h-100 d-flex flex-column"
                                 id="{{ $instanceId }}_grid_scroll"
                                 style="overflow-y:auto;">

                                {{-- Loading Skeleton --}}
                                <div id="{{ $instanceId }}_loader" class="text-center py-5">
                                    <i class="dw dw-refresh1 fa-spin fa-2x text-primary mb-2"></i>
                                    <div class="text-muted font-13">در حال بارگذاری کتابخانه رسانه‌ها...</div>
                                </div>

                                {{-- Error State --}}
                                <div id="{{ $instanceId }}_error_state" class="alert alert-danger d-none m-3 text-center">
                                    <i class="dw dw-warning mr-1"></i>
                                    <span id="{{ $instanceId }}_error_msg">خطا در بارگذاری رسانه‌ها.</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ml-2" id="{{ $instanceId }}_retry_btn">
                                        تلاش مجدد
                                    </button>
                                </div>

                                {{-- Empty Grid State --}}
                                <div id="{{ $instanceId }}_empty_grid" class="text-center py-5 text-muted d-none">
                                    <i class="dw dw-image fa-3x mb-2 text-muted" style="opacity:.4;"></i>
                                    <div class="font-14 font-weight-bold mb-1">هیچ پرونده‌ای یافت نشد</div>
                                    <small>از زبانه «بارگذاری پرونده جدید» برای افزودن فایل استفاده کنید.</small>
                                </div>

                                {{-- The Media Grid --}}
                                <div id="{{ $instanceId }}_media_grid"
                                     class="d-grid"
                                     style="display:grid; grid-template-columns:repeat(auto-fill, minmax(115px, 1fr)); gap:10px;">
                                </div>

                                {{-- Load More --}}
                                <div id="{{ $instanceId }}_load_more_wrap" class="text-center py-3 d-none">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm px-4"
                                            id="{{ $instanceId }}_load_more_btn">
                                        بارگذاری موارد بیشتر...
                                    </button>
                                </div>
                            </div>

                            {{-- Sidebar: SEO Details --}}
                            <div class="col-lg-4 col-md-5 h-100 border-right bg-white p-3"
                                 style="overflow-y:auto;">

                                {{-- No Selection --}}
                                <div id="{{ $instanceId }}_side_empty"
                                     class="msp-side-empty h-100 flex-column align-items-center justify-content-center text-center text-muted p-4"
                                     style="display: flex;">
                                    <i class="dw dw-picture-1 fa-3x mb-2 text-muted" style="opacity:.3;"></i>
                                    <h6 class="font-14 font-weight-bold mb-1">هیچ تصویری انتخاب نشده است</h6>
                                    <small>روی یک تصویر کلیک کنید تا جزئیات و تنظیمات سئو نمایش داده شود.</small>
                                </div>

                                {{-- Selection Details --}}
                                <div id="{{ $instanceId }}_side_details" class="msp-side-details" style="display: none;">
                                    <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                                        <h6 class="text-blue font-14 font-weight-bold mb-0">جزئیات پرونده و سئو</h6>
                                        <span class="badge badge-light font-12" id="{{ $instanceId }}_side_id"></span>
                                    </div>

                                    {{-- Thumbnail + Meta --}}
                                    <div class="d-flex mb-3 pb-3 border-bottom" style="gap:12px;">
                                        <div style="width:80px;height:80px;border-radius:6px;overflow:hidden;background:#f8f9fa;border:1px solid #e9ecef;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                                            <img id="{{ $instanceId }}_side_preview"
                                                 src="" alt=""
                                                 style="width:100%;height:100%;object-fit:contain;"
                                                 onerror="this.onerror=null; this.src='/vendors/images/img2.jpg';">
                                        </div>
                                        <div class="font-12 text-muted" style="overflow:hidden;flex:1;">
                                            <div id="{{ $instanceId }}_side_filename"
                                                 class="font-weight-bold text-dark text-truncate mb-1"
                                                 style="max-width:200px;"></div>
                                            <div id="{{ $instanceId }}_side_filesize" class="mb-1 font-11"></div>
                                            <div id="{{ $instanceId }}_side_filedate" class="font-11 mb-2"></div>
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-info font-11 py-0 px-2"
                                                    id="{{ $instanceId }}_copy_url_btn">
                                                <i class="dw dw-copy mr-1"></i> کپی پیوند
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Display Name --}}
                                    <div class="form-group mb-2">
                                        <label class="font-12 font-weight-bold mb-1">نام پرونده</label>
                                        <input type="text"
                                               class="form-control form-control-sm"
                                               id="{{ $instanceId }}_side_name"
                                               placeholder="نام نمایشی فایل">
                                    </div>

                                    {{-- Alt FA --}}
                                    <div class="form-group mb-2">
                                        <label class="font-12 font-weight-bold mb-1 d-flex justify-content-between">
                                            <span>متن جایگزین (Alt) - فارسی</span>
                                            <span class="badge badge-light">FA</span>
                                        </label>
                                        <input type="text" class="form-control form-control-sm"
                                               id="{{ $instanceId }}_side_alt_fa"
                                               dir="rtl" placeholder="توضیح تصویر برای سئو">
                                    </div>

                                    {{-- Alt EN --}}
                                    <div class="form-group mb-2">
                                        <label class="font-12 font-weight-bold mb-1 d-flex justify-content-between">
                                            <span>Alt Text - English</span>
                                            <span class="badge badge-light">EN</span>
                                        </label>
                                        <input type="text" class="form-control form-control-sm"
                                               id="{{ $instanceId }}_side_alt_en"
                                               dir="ltr" placeholder="Alt description in English">
                                    </div>

                                    {{-- Desc FA --}}
                                    <div class="form-group mb-2">
                                        <label class="font-12 font-weight-bold mb-1 d-flex justify-content-between">
                                            <span>توضیحات / کپشن - فارسی</span>
                                            <span class="badge badge-light">FA</span>
                                        </label>
                                        <textarea class="form-control form-control-sm"
                                                  rows="2"
                                                  id="{{ $instanceId }}_side_desc_fa"
                                                  dir="rtl"
                                                  placeholder="توضیحات تصویر"></textarea>
                                    </div>

                                    {{-- Desc EN --}}
                                    <div class="form-group mb-2">
                                        <label class="font-12 font-weight-bold mb-1 d-flex justify-content-between">
                                            <span>Caption - English</span>
                                            <span class="badge badge-light">EN</span>
                                        </label>
                                        <textarea class="form-control form-control-sm"
                                                  rows="2"
                                                  id="{{ $instanceId }}_side_desc_en"
                                                  dir="ltr"
                                                  placeholder="English caption or description"></textarea>
                                    </div>

                                    {{-- Auto-save status --}}
                                    <div class="mt-1 mb-3 text-right">
                                        <small id="{{ $instanceId }}_side_save_status"
                                               class="text-muted font-11 font-italic">
                                            تغییرات به صورت خودکار ذخیره می‌شوند.
                                        </small>
                                    </div>

                                    {{-- Delete --}}
                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm btn-block"
                                            id="{{ $instanceId }}_side_delete_btn">
                                        <i class="dw dw-trash mr-1"></i> حذف همیشگی پرونده
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Dropzone Upload --}}
                <div class="tab-pane fade h-100 p-4"
                     id="{{ $instanceId }}_pane_upload"
                     role="tabpanel"
                     style="overflow-y:auto;">
                    <div class="h-100 d-flex flex-column justify-content-center align-items-center">
                        <div class="text-center mb-4">
                            <h4 class="text-blue mb-1">بارگذاری پرونده‌های تازه</h4>
                            <p class="text-muted font-14">پرونده‌ها را به کادر زیر بکشید یا برای انتخاب از دستگاه خود کلیک کنید.</p>
                        </div>

                        <div style="width:100%;max-width:680px;">
                            {{-- Dedicated drop container (keeps fixed neat dimensions) --}}
                            <form class="media-dropzone-uploader"
                                  action="{{ route('api.media.upload') }}"
                                  id="{{ $instanceId }}_dropzone"
                                  enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="collection" value="{{ $collection }}">
                                <input type="file"
                                       id="{{ $instanceId }}_native_file_input"
                                       style="display:none;"
                                       accept="{{ $accept }}"
                                       {{ $isMultiple ? 'multiple' : '' }}>
                                <div class="fallback" style="display:none !important;">
                                    <input type="file" name="file" multiple>
                                </div>
                                <div class="dz-message text-center p-4">
                                    <i class="dw dw-upload fa-3x text-primary mb-3 d-block"></i>
                                    <h5 class="text-dark font-16 mb-2">پرونده‌ها را برای بارگذاری اینجا رها کنید</h5>
                                    <button type="button" class="btn btn-primary btn-sm px-4 font-weight-bold" id="{{ $instanceId }}_select_files_btn">
                                        <i class="dw dw-folder-1 mr-1"></i> گزینش پرونده‌ها از رایانه
                                    </button>
                                    <div class="text-muted small mt-2">پشتیبانی از فرمت‌های تصویری و چندرسانه‌ای (تا ۵۰ مگابایت)</div>
                                </div>
                            </form>

                            {{-- External Previews Container: Uploading cards display here cleanly --}}
                            <div id="{{ $instanceId }}_dropzone_previews" class="dropzone-previews-container mt-3 d-flex flex-wrap justify-content-center" style="gap:12px;"></div>

                            <div id="{{ $instanceId }}_upload_notice" class="alert alert-success d-none mt-3 text-center font-13 py-2">
                                <i class="dw dw-check mr-1"></i> پرونده با موفقیت بارگذاری و برگزیده شد.
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- /.modal-body --}}

            {{-- ── Modal Footer ── --}}
            <div class="modal-footer py-2 px-3 bg-light border-top d-flex justify-content-between align-items-center">
                <div class="font-13 text-muted">
                    <span id="{{ $instanceId }}_footer_summary">هیچ تصویری برگزیده نشده است.</span>
                </div>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        انصراف
                    </button>
                    <button type="button"
                            class="btn btn-primary btn-sm px-4 font-weight-bold"
                            id="{{ $instanceId }}_insert_btn"
                            disabled>
                        <i class="dw dw-check mr-1"></i>
                        @if($isMultiple)
                            افزودن به گالری
                        @else
                            انتخاب تصویر شاخص
                        @endif
                    </button>
                </div>
            </div>

        </div>{{-- /.modal-content --}}
    </div>{{-- /.modal-dialog --}}
</div>{{-- /.modal --}}
@endpush


{{-- ============================================================ --}}
{{-- CSS — pushed once to @stack('style')                        --}}
{{-- ============================================================ --}}
@once
@push('style')
<link rel="stylesheet" href="{{ asset('src/plugins/dropzone/src/dropzone.css') }}">
<style>
.media-grid-item {
    aspect-ratio: 1/1;
    border-radius: 6px;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    border: 2px solid #e9ecef;
    background: #fff;
    transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}
.media-grid-item:hover {
    transform: translateY(-2px);
    border-color: #007bff;
    box-shadow: 0 4px 8px rgba(0,0,0,.08);
}
.media-grid-item.selected {
    border: 3px solid #007bff !important;
    box-shadow: 0 0 0 1px #007bff, 0 4px 10px rgba(0,123,255,.25) !important;
    background: #eef6ff;
}
.media-grid-item .mgr-badge {
    position: absolute;
    top: 5px; right: 5px;
    background: #007bff;
    color: #fff;
    width: 22px; height: 22px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 11px;
    box-shadow: 0 1px 3px rgba(0,0,0,.3);
    z-index: 5;
}
.media-grid-item .mgr-title {
    position: absolute;
    bottom: 0; left: 0; right: 0;
    background: rgba(0,0,0,.65);
    color: #fff;
    font-size: 10px;
    padding: 2px 4px;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    z-index: 4;
}
.media-dropzone-uploader {
    min-height: 220px;
    border: 2px dashed #007bff;
    border-radius: 8px;
    background: #fdfdfd;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    cursor: pointer;
    position: relative;
    padding: 24px 16px;
    transition: border-color .2s ease, background-color .2s ease;
}
.media-dropzone-uploader:hover {
    background: #f8fbff;
    border-color: #0056b3;
}
.media-dropzone-uploader.dz-drag-hover {
    border-color: #28a745 !important;
    background: #f0fff4 !important;
}
.media-dropzone-uploader .fallback {
    display: none !important;
}
.media-dropzone-uploader .dz-message {
    margin: 0 auto;
    cursor: pointer;
}
/* Hide unstyled / oversized default Dropzone SVG markers */
.media-dropzone-uploader .dz-success-mark,
.media-dropzone-uploader .dz-error-mark,
.dropzone-previews-container .dz-success-mark,
.dropzone-previews-container .dz-error-mark {
    display: none !important;
}
/* Modern Dropzone Preview Cards inside dedicated preview container */
.dropzone-previews-container .dz-preview {
    position: relative !important;
    display: inline-block !important;
    vertical-align: top !important;
    margin: 8px !important;
    width: 140px !important;
    background: #fff !important;
    border-radius: 8px !important;
    border: 1px solid #dee2e6 !important;
    padding: 8px !important;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06) !important;
    text-align: center !important;
    cursor: default !important;
}
.dropzone-previews-container .dz-preview .dz-image {
    width: 124px !important;
    height: 124px !important;
    border-radius: 6px !important;
    overflow: hidden !important;
    background: #f8f9fa !important;
    position: relative !important;
    display: block !important;
    margin: 0 auto !important;
}
.dropzone-previews-container .dz-preview .dz-image img {
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
    display: block !important;
}
.dropzone-previews-container .dz-preview .dz-remove {
    display: none !important;
}
.msp-side-empty-hidden {
    display: none !important;
}
.msp-side-details-hidden {
    display: none !important;
}
.dropzone-previews-container .dz-preview .dz-details {
    margin-top: 6px;
    font-size: 11px;
    line-height: 1.3;
    color: #495057;
    text-align: center;
}
.dropzone-previews-container .dz-preview .dz-details .dz-filename {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
}
.dropzone-previews-container .dz-preview .dz-details .dz-size {
    font-size: 10px;
    color: #6c757d;
}
.dropzone-previews-container .dz-preview .dz-progress {
    height: 6px;
    background: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
    margin-top: 6px;
}
.dropzone-previews-container .dz-preview .dz-progress .dz-upload {
    display: block;
    height: 100%;
    background: #007bff;
    width: 0;
    transition: width .2s ease;
}
.dropzone-previews-container .dz-preview.dz-complete .dz-progress {
    display: none;
}
.dropzone-previews-container .dz-preview .dz-error-message {
    color: #dc3545;
    font-size: 11px;
    margin-top: 4px;
}
.gallery-preview-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1) !important;
}
.gallery-add-tile:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,123,255,0.15) !important;
}
</style>
@endpush
@endonce


{{-- ============================================================ --}}
{{-- JS — pushed to @stack('js'): runs AFTER jQuery + Bootstrap  --}}
{{-- Note: dropzone.js is loaded in layout/foot-page.blade.php    --}}
{{-- ============================================================ --}}
@push('js')
<script>
(function () {
    'use strict';

    // ── Global MediaSelectorManager API (expose immediately on window) ─
    // Must be on window before any click handlers run. No inline onclick.
    window.MediaSelectorManager = window.MediaSelectorManager || {
        _instances: {},
        _initializers: {},
        _docBound: false,
        open: function (id) {
            var i = this._instances[id];
            if (i) {
                i.open();
            } else {
                $('#' + id + '_modal').modal('show');
            }
        },
        clear: function (id) {
            var i = this._instances[id];
            if (i) {
                i.clear();
            }
        },
        removeItem: function (id, itemId) {
            var i = this._instances[id];
            if (i && typeof i.removeItem === 'function') {
                i.removeItem(itemId);
            } else {
                $('#' + id + '_gal_card_' + itemId).remove();
                $('#' + id + '_inputs_container input[data-media-id="' + itemId + '"]').remove();
            }
        },
        cloneInstance: function (fromId, toId) {
            var $fromModal = $('#' + fromId + '_modal');
            if ($fromModal.length && !$('#' + toId + '_modal').length) {
                var modalHtml = $fromModal[0].outerHTML.split(fromId).join(toId);
                $('body').append(modalHtml);
            }
            var initFn = this._initializers[fromId];
            if (typeof initFn === 'function') {
                initFn(toId);
            }
        },
        pick: function (opts) {
            opts = opts || {};
            var cb = opts.onSelect || opts.callback;
            var isMulti = !!opts.multiple;
            var inst = this._instances['editor_media_picker'];
            if (!inst) {
                var keys = Object.keys(this._instances);
                if (keys.length > 0) {
                    inst = this._instances[keys[0]];
                }
            }
            if (inst && typeof inst.openPicker === 'function') {
                inst.openPicker(cb, { multiple: isMulti });
                return true;
            }
            return false;
        },
        /**
         * Document-level delegation: works for static + dynamically cloned selectors.
         * Trigger markup uses data-ms-action="open|clear|remove" (never inline onclick).
         */
        bindDocumentDelegation: function () {
            if (this._docBound) return;
            this._docBound = true;
            document.addEventListener('click', function (e) {
                var target = e.target.closest('[data-ms-action]');
                if (!target) return;
                var wrapper = target.closest('.media-selector-component[data-instance]');
                if (!wrapper) return;
                var id = wrapper.getAttribute('data-instance');
                if (!id) return;
                var action = target.getAttribute('data-ms-action');
                var mgr = window.MediaSelectorManager;
                if (action === 'open') {
                    e.preventDefault();
                    mgr.open(id);
                } else if (action === 'clear') {
                    e.preventDefault();
                    mgr.clear(id);
                } else if (action === 'remove') {
                    e.preventDefault();
                    var mediaId = target.getAttribute('data-media-id');
                    if (mediaId) mgr.removeItem(id, mediaId);
                }
            });
        }
    };

    window.MediaSelectorManager.bindDocumentDelegation();

    // ── Helper to guarantee Dropzone constructor is loaded ────────────
    function ensureDropzoneLoaded(cb) {
        if (typeof Dropzone === 'function') {
            if (cb) cb();
            return;
        }

        // Resilient fallback: dynamically inject script if not yet present
        if (!document.querySelector('script[src*="dropzone.js"]')) {
            var dzScript = document.createElement('script');
            dzScript.src = @json(asset('src/plugins/dropzone/src/dropzone.js'));
            document.head.appendChild(dzScript);
        }

        var checkCount = 0;
        var timer = setInterval(function () {
            checkCount++;
            if (typeof Dropzone === 'function') {
                clearInterval(timer);
                if (cb) cb();
            } else if (checkCount > 60) {
                clearInterval(timer);
                console.error('[MediaSelector] Dropzone failed to load');
            }
        }, 50);
    }

    // ── Global Configuration ──────────────────────────────────────────
    var ORIG_ID      = @json($instanceId);
    var COLLECTION   = @json($collection);
    var ACCEPT       = @json($accept);
    var API_INDEX    = @json(route('api.media.index'));
    var API_BASE     = @json(url('/api/media'));
    var API_UPLOAD   = @json(route('api.media.upload'));
    var CSRF         = (document.querySelector('meta[name="csrf-token"]') || {}).content || @json(csrf_token());
    var DEFAULT_TYPE = @json($defaultTypeFilter);
    var MULTIPLE     = @json($isMultiple);
    var MAX_ITEMS    = @json($max ? (int) $max : null);
    var INPUT_NAME   = @json($name);

    function createInstance(instanceId) {
        var ID = instanceId;
        var wrapperEl = document.getElementById(ID + '_wrapper');
        var INSTANCE_INPUT_NAME = (wrapperEl && wrapperEl.getAttribute('data-input-name')) || INPUT_NAME;

        // ── Instance State ─────────────────────────────────────────────
        var instance       = null;
        var pickerCallback = null;
        var pickerMultiple = null;
        var currentPage   = 1;
        var lastPage      = 1;
        var isLoading     = false;
        var currentSearch = '';
        var selectedMedia = null;         // for single mode
        var selectedItems = {};           // id → item (for multiple mode)
        var mediaMap      = {};           // id → item (loaded library cache)
        var saveTimer     = null;
        var searchTimer   = null;
        var dzInstance    = null;
        var libraryLoaded = false;

        function isMultiMode() {
            return pickerCallback ? pickerMultiple : MULTIPLE;
        }

        // ── DOM helper ─────────────────────────────────────────────────
        function el(suffix) {
            return document.getElementById(ID + '_' + suffix);
        }

        // ── Initialise instance ────────────────────────────────────────
        function init() {
            instance = {
                open:       openModal,
                clear:      clearSelection,
                removeItem: removeGalleryItem,
                openPicker: function (callback, opts) {
                    opts = opts || {};
                    pickerCallback = callback;
                    pickerMultiple = typeof opts.multiple === 'boolean' ? opts.multiple : MULTIPLE;
                    selectedMedia = null;
                    selectedItems = {};
                    if (el('media_grid')) {
                        el('media_grid').querySelectorAll('.media-grid-item').forEach(function (c) {
                            c.classList.remove('selected');
                            var b = c.querySelector('.mgr-badge');
                            if (b) b.classList.add('d-none');
                        });
                    }
                    updateFooter();
                    openModal();
                },
            };
            window.MediaSelectorManager._instances[ID] = instance;
            // Clicks: handled once via MediaSelectorManager.bindDocumentDelegation()
            // (data-ms-action on triggers — no inline onclick / no per-wrapper listeners)

            // Load initial gallery values and previews if present
            if (MULTIPLE) {
                var initialCards = document.querySelectorAll('#' + ID + '_gallery_grid .gallery-preview-card');
                initialCards.forEach(function (c) {
                    var mId  = c.getAttribute('data-media-id');
                    var url  = c.getAttribute('data-url') || (c.querySelector('img') ? c.querySelector('img').src : '');
                    var name = c.getAttribute('data-name') || '';
                    if (mId) {
                        selectedItems[mId] = {
                            id: mId,
                            url: url,
                            preview_url: url,
                            file_name: name,
                            name: name
                        };
                        mediaMap[mId] = selectedItems[mId];
                    }
                });
                var initialInputs = document.querySelectorAll('#' + ID + '_inputs_container input');
                initialInputs.forEach(function (inp) {
                    var mId = inp.value;
                    if (mId && !selectedItems[mId]) {
                        selectedItems[mId] = { id: mId };
                    }
                });
            }

            // Bootstrap modal events
            $(document).on('shown.bs.modal', '#' + ID + '_modal', function () {
                if (!libraryLoaded) {
                    loadLibrary(1, true);
                    libraryLoaded = true;
                }
                initDropzone();
            });

            // Prevent aria-hidden focus warning
            $('#' + ID + '_modal').on('hide.bs.modal', function () {
                if (document.activeElement && $('#' + ID + '_modal')[0] && $('#' + ID + '_modal')[0].contains(document.activeElement)) {
                    document.activeElement.blur();
                }
            });

            $('#' + ID + '_modal').on('hidden.bs.modal', function () {
                pickerCallback = null;
            });

            // Filters, search, pagination
            bindEvent(el('type_filter'),       'change', function () { loadLibrary(1, true); });
            bindEvent(el('collection_filter'), 'change', function () { loadLibrary(1, true); });
            bindEvent(el('refresh_btn'),       'click',  function () { loadLibrary(1, true); });
            bindEvent(el('retry_btn'),         'click',  function () { loadLibrary(1, true); });
            bindEvent(el('load_more_btn'),     'click',  function () {
                if (currentPage < lastPage) loadLibrary(currentPage + 1, false);
            });

            bindEvent(el('search_input'), 'input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    currentSearch = el('search_input').value;
                    loadLibrary(1, true);
                }, 350);
            });

            // Infinite scroll
            var scrollEl = el('grid_scroll');
            if (scrollEl) {
                scrollEl.addEventListener('scroll', function () {
                    if (!isLoading && currentPage < lastPage) {
                        if (scrollEl.scrollTop + scrollEl.clientHeight >= scrollEl.scrollHeight - 60) {
                            loadLibrary(currentPage + 1, false);
                        }
                    }
                });
            }

            // SEO inputs debounced save
            ['side_name', 'side_alt_fa', 'side_alt_en', 'side_desc_fa', 'side_desc_en'].forEach(function (field) {
                bindEvent(el(field), 'input', queueSave);
            });

            // Modal action buttons
            bindEvent(el('insert_btn'),      'click', insertMedia);
            bindEvent(el('side_delete_btn'), 'click', deleteMedia);

            // Initial single-item preview load (if value given but no previewUrl)
            if (!MULTIPLE && ID === ORIG_ID) {
                @if(!$isMultiple && $initialValue && !is_array($initialValue) && !$previewUrl)
                    fetchJson(API_BASE + '/{{ $initialValue }}')
                        .then(function (res) {
                            if (res && res.success && res.data) {
                                var m   = res.data;
                                var url = m.url || m.original_url || m.preview_url || '';
                                if (url) {
                                    el('preview_img').src          = url;
                                    el('preview_name').textContent = m.file_name || m.name || 'رسانه انتخاب‌شده';
                                    el('preview_meta').textContent = 'شناسه: ' + m.id + ' | ' + fmtBytes(m.size);
                                    el('filled_state').classList.remove('d-none');
                                    el('empty_state').classList.add('d-none');
                                }
                            }
                        })
                        .catch(function () {});
                @endif
            }

            // File picker triggers
            function triggerFilePicker(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                ensureDropzoneLoaded(function () {
                    initDropzone();
                    if (dzInstance && dzInstance.hiddenFileInput) {
                        dzInstance.hiddenFileInput.click();
                        return;
                    }
                    var nativeInp = el('native_file_input');
                    if (nativeInp) {
                        nativeInp.click();
                    }
                });
            }

            bindEvent(el('select_files_btn'), 'click', triggerFilePicker);
            bindEvent(el('dropzone'), 'click', function (e) {
                if (e.target.closest('.dz-preview') || e.target.closest('input')) return;
                triggerFilePicker(e);
            });

            var nativeInp = el('native_file_input');
            if (nativeInp) {
                nativeInp.addEventListener('change', function () {
                    if (this.files && this.files.length) {
                        var filesToUpload = Array.prototype.slice.call(this.files);
                        this.value = '';
                        ensureDropzoneLoaded(function () {
                            initDropzone();
                            if (dzInstance) {
                                for (var f = 0; f < filesToUpload.length; f++) {
                                    dzInstance.addFile(filesToUpload[f]);
                                }
                            }
                        });
                    }
                });
            }

            bindEvent(el('tab_upload_btn'), 'click', function () {
                ensureDropzoneLoaded(function () {
                    initDropzone();
                });
            });
        }

        // ── Open modal ────────────────────────────────────────────────
        function openModal() {
            $('#' + ID + '_modal').modal('show');
            ensureDropzoneLoaded(function () {
                initDropzone();
            });
            setTimeout(function () {
                if (!libraryLoaded) {
                    loadLibrary(1, true);
                    libraryLoaded = true;
                }
                ensureDropzoneLoaded(function () {
                    initDropzone();
                });
            }, 100);
        }

        // ── Initialise Dropzone safely ────────────────────────────────
        function initDropzone() {
            if (dzInstance) return;
            var dzEl = el('dropzone');
            if (!dzEl) return;

            if (typeof Dropzone !== 'function') {
                ensureDropzoneLoaded(function () {
                    initDropzone();
                });
                return;
            }

            try {
                Dropzone.autoDiscover = false;
            } catch (e) {}

            // Destroy any existing Dropzone on this element
            if (dzEl.dropzone) {
                try { dzEl.dropzone.destroy(); } catch (e) {}
            }
            if (Array.isArray(Dropzone.instances)) {
                for (var i = Dropzone.instances.length - 1; i >= 0; i--) {
                    if (Dropzone.instances[i].element === dzEl) {
                        try { Dropzone.instances[i].destroy(); } catch(e) {}
                    }
                }
            }

            try {
                dzInstance = new Dropzone(dzEl, {
                    url:                   API_UPLOAD,
                    paramName:             'file',
                    maxFilesize:           50,
                    acceptedFiles:         ACCEPT,
                    addRemoveLinks:        false,
                    clickable:             true,
                    hiddenInputContainer:  '#' + ID + '_modal',
                    previewsContainer:     '#' + ID + '_dropzone_previews',
                    previewTemplate: `
                        <div class="dz-preview dz-file-preview shadow-sm" style="width:130px;min-height:150px;background:#fff;border-radius:8px;border:1px solid #dee2e6;padding:6px;text-align:center;position:relative;">
                            <div class="dz-image" style="width:116px;height:116px;border-radius:6px;overflow:hidden;background:#f8f9fa;margin:0 auto;position:relative;">
                                <img data-dz-thumbnail style="width:100%;height:100%;display:block;" />
                            </div>
                            <div class="dz-details mt-2">
                                <div class="dz-filename text-truncate font-weight-bold font-12" style="max-width:116px;"><span data-dz-name></span></div>
                                <div class="dz-size text-muted font-11"><span data-dz-size></span></div>
                            </div>
                            <div class="dz-progress" style="height:6px;background:#e9ecef;border-radius:3px;overflow:hidden;margin-top:6px;">
                                <span class="dz-upload" data-dz-uploadprogress style="background:#007bff;display:block;height:100%;width:0;transition:width .2s;"></span>
                            </div>
                            <div class="dz-error-message text-danger font-11 mt-1"><span data-dz-errormessage></span></div>
                        </div>
                    `,
                    headers: {
                        'X-CSRF-TOKEN':     CSRF,
                        'Accept':           'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    dictDefaultMessage: 'پرونده‌ها را برای بارگذاری اینجا رها کنید',
                    init: function () {
                        this.on('sending', function (file, xhr, formData) {
                            formData.append('collection', COLLECTION);
                            formData.append('_token', CSRF);
                        });
                        this.on('success', function (file, response) {
                            var uploaded = (response && response.data) ? response.data : response;
                            if (uploaded && uploaded.id) {
                                mediaMap[uploaded.id] = uploaded;
                                var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;
                                if (isMulti) {
                                    selectedItems[uploaded.id] = uploaded;
                                } else {
                                    selectedMedia = uploaded;
                                    selectedItems = {};
                                    selectedItems[uploaded.id] = uploaded;
                                }
                                updateFooter();
                                fillSidebar(uploaded);

                                var notice = el('upload_notice');
                                if (notice) {
                                    var isDuplicateReused = Boolean((response && response.duplicate_reused) || uploaded.duplicate_reused);
                                    notice.classList.remove('d-none', 'alert-success', 'alert-info');
                                    notice.classList.add(isDuplicateReused ? 'alert-info' : 'alert-success');
                                    if (isDuplicateReused) {
                                        var dupMsg = (response && response.message) || 'این تصویر قبلاً در کتابخانه رسانه موجود بود و انتخاب شد';
                                        notice.innerHTML = '<i class="dw dw-info mr-1"></i> ' + esc(dupMsg);
                                    } else {
                                        notice.innerHTML = '<i class="dw dw-check mr-1"></i> تصویر «' + esc(uploaded.file_name || uploaded.name) + '» با موفقیت بارگذاری و برگزیده شد.';
                                    }
                                }
                            }
                        });
                        this.on('queuecomplete', function () {
                            setTimeout(function () {
                                var tabBtn = el('tab_library_btn');
                                if (tabBtn) {
                                    if (typeof $(tabBtn).tab === 'function') {
                                        $(tabBtn).tab('show');
                                    }
                                    tabBtn.click();
                                }
                                loadLibrary(1, true, function () {
                                    var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                                        Object.keys(selectedItems).forEach(function (k) {
                                            highlightSelectedGridItem(k);
                                        });
                                    } else if (selectedMedia) {
                                        selectItem(selectedMedia.id, true);
                                    }
                                });
                            }, 600);
                        });
                        this.on('error', function (file, msg) {
                            var text = typeof msg === 'object' && msg.message ? msg.message : msg;
                            console.error('[MediaSelector] Dropzone error:', text);
                            alert('خطا در بارگذاری پرونده: ' + text);
                        });
                    },
                });
            } catch (e) {
                console.error('[MediaSelector] Dropzone init failed:', e);
            }
        }

        // ── Load media library from API ────────────────────────────────
        function loadLibrary(page, reset, onComplete) {
            if (isLoading) return;
            isLoading   = true;
            currentPage = page;

            var grid       = el('media_grid');
            var loader     = el('loader');
            var errorState = el('error_state');
            var emptyGrid  = el('empty_grid');
            var loadMore   = el('load_more_wrap');
            var totalEl    = el('total_count');

            if (reset) {
                grid.innerHTML = '';
                mediaMap = {};
                loader.classList.remove('d-none');
                errorState.classList.add('d-none');
                emptyGrid.classList.add('d-none');
                if (loadMore) loadMore.classList.add('d-none');
            }

            var colVal    = (el('collection_filter') || {}).value || '';
            var typeVal   = (el('type_filter') || {}).value  || DEFAULT_TYPE;

            var url = API_INDEX + '?page=' + page + '&per_page=28';
            if (colVal.trim())          url += '&collection=' + encodeURIComponent(colVal.trim());
            if (typeVal.trim())         url += '&type='       + encodeURIComponent(typeVal.trim());
            if (currentSearch.trim())   url += '&search='     + encodeURIComponent(currentSearch.trim());

            fetchJson(url)
                .then(function (res) {
                    isLoading = false;
                    loader.classList.add('d-none');

                    var items      = (res && res.data)       ? res.data       : [];
                    var pagination = (res && res.pagination) ? res.pagination : {};
                    lastPage       = pagination.last_page || 1;
                    var total      = (pagination.total !== undefined) ? pagination.total : items.length;

                    totalEl.textContent = 'مجموع پرونده‌ها: ' + total;

                    if (items.length === 0 && reset) {
                        emptyGrid.classList.remove('d-none');
                        if (typeof onComplete === 'function') onComplete();
                        return;
                    }

                    renderItems(items);

                    if (reset && selectedMedia && selectedMedia.id && !mediaMap[selectedMedia.id]) {
                        mediaMap[selectedMedia.id] = selectedMedia;
                        if (grid && !grid.querySelector('[data-id="' + selectedMedia.id + '"]')) {
                            grid.insertBefore(buildCard(selectedMedia), grid.firstChild);
                        }
                    }

                    if (currentPage < lastPage) {
                        loadMore.classList.remove('d-none');
                    } else {
                        loadMore.classList.add('d-none');
                    }

                    // Re-highlight selected items
                    var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                        Object.keys(selectedItems).forEach(function (k) {
                            highlightSelectedGridItem(k);
                        });
                    } else if (selectedMedia && mediaMap[selectedMedia.id]) {
                        selectItem(selectedMedia.id, true);
                    }

                    if (typeof onComplete === 'function') onComplete();
                })
                .catch(function (err) {
                    isLoading = false;
                    loader.classList.add('d-none');
                    errorState.classList.remove('d-none');
                    el('error_msg').textContent = err && err.message ? err.message : String(err);
                    console.error('[MediaSelector] loadLibrary error:', err);
                });
        }

        // ── Render thumbnail cards ─────────────────────────────────────
        function renderItems(items) {
            var grid = el('media_grid');
            var frag = document.createDocumentFragment();
            items.forEach(function (item) {
                mediaMap[item.id] = item;
                frag.appendChild(buildCard(item));
            });
            grid.appendChild(frag);
        }

        function buildCard(item) {
            var box   = document.createElement('div');
            var isImg = isImage(item.mime_type);
            var thumb = getThumb(item);
            var name  = item.file_name || item.name || 'بدون نام';
            var isSel = MULTIPLE ? Boolean(selectedItems[item.id]) : (selectedMedia && String(selectedMedia.id) === String(item.id));

            box.className = 'media-grid-item' + (isSel ? ' selected' : '');
            box.setAttribute('data-id', item.id);
            box.innerHTML =
                (isImg && thumb
                    ? '<img src="' + esc(thumb) + '" alt="' + esc(name) + '" loading="lazy" style="width:100%;height:100%;" onerror="this.onerror=null; this.src=\'/vendors/images/img2.jpg\';">'
                    : '<i class="dw dw-file fa-3x text-muted"></i>') +
                '<div class="mgr-title" title="' + esc(name) + '">' + esc(name) + '</div>' +
                '<div class="mgr-badge ' + (isSel ? '' : 'd-none') + '"><i class="dw dw-check"></i></div>';

            box.addEventListener('click', function (e) {
                e.stopPropagation();
                selectItem(item.id);
            });
            box.addEventListener('dblclick', function (e) {
                e.stopPropagation();
                selectItem(item.id);
                if (!MULTIPLE) insertMedia();
            });
            return box;
        }

        function highlightSelectedGridItem(id) {
            var grid = el('media_grid');
            if (!grid) return;
            var card = grid.querySelector('[data-id="' + id + '"]');
            if (card) {
                card.classList.add('selected');
                var badge = card.querySelector('.mgr-badge');
                if (badge) badge.classList.remove('d-none');
            }
        }

        // ── Select an item ─────────────────────────────────────────────
        function selectItem(id, updateSidebar) {
            var item = mediaMap[id];
            if (!item) return;
            if (updateSidebar === undefined) updateSidebar = true;

            var grid = el('media_grid');
            var card = grid ? grid.querySelector('[data-id="' + id + '"]') : null;

            var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                // Toggle selection
                if (selectedItems[id]) {
                    delete selectedItems[id];
                    if (card) {
                        card.classList.remove('selected');
                        var badge = card.querySelector('.mgr-badge');
                        if (badge) badge.classList.add('d-none');
                    }
                } else {
                    if (MAX_ITEMS && Object.keys(selectedItems).length >= MAX_ITEMS) {
                        alert('حداکثر می‌توانید ' + MAX_ITEMS + ' تصویر برای این بخش انتخاب کنید.');
                        return;
                    }
                    selectedItems[id] = item;
                    if (card) {
                        card.classList.add('selected');
                        var badge = card.querySelector('.mgr-badge');
                        if (badge) badge.classList.remove('d-none');
                    }
                }
                if (updateSidebar) fillSidebar(item);
                updateFooter();
            } else {
                // Single item selection
                selectedMedia = item;
                if (grid) {
                    grid.querySelectorAll('.media-grid-item').forEach(function (c) {
                        c.classList.remove('selected');
                        var b = c.querySelector('.mgr-badge');
                        if (b) b.classList.add('d-none');
                    });
                }
                if (card) {
                    card.classList.add('selected');
                    var badge = card.querySelector('.mgr-badge');
                    if (badge) badge.classList.remove('d-none');
                }
                if (updateSidebar) fillSidebar(item);
                updateFooter();
            }
        }

        // ── Populate sidebar SEO panel ─────────────────────────────────
        function fillSidebar(item) {
            var emptyEl = el('side_empty');
            var detEl   = el('side_details');
            if (emptyEl) {
                emptyEl.style.setProperty('display', 'none', 'important');
                emptyEl.classList.add('msp-side-empty-hidden');
                emptyEl.classList.add('d-none');
                emptyEl.classList.remove('d-flex');
            }
            if (detEl) {
                detEl.style.setProperty('display', 'block', 'important');
                detEl.classList.remove('msp-side-details-hidden');
                detEl.classList.remove('d-none');
            }

            var url = item.url || item.original_url || item.preview_url || '';
            el('side_preview').src          = url;
            el('side_id').textContent       = '#' + item.id;
            el('side_filename').textContent  = item.file_name || item.name || '';
            el('side_filesize').textContent  = fmtBytes(item.size || 0) + ' | ' + (item.mime_type || 'نامشخص');
            el('side_filedate').textContent  = 'بارگذاری: ' +
                (item.created_at ? new Date(item.created_at).toLocaleDateString('fa-IR') : '—');
            el('side_name').value = item.name || '';

            var cp      = item.custom_properties || {};
            var rawAlt  = cp.alt  || cp.alt_text  || (cp.seo && cp.seo.alt_text)  || {};
            var rawDesc = cp.description || cp.caption || (cp.seo && cp.seo.caption) || {};

            el('side_alt_fa').value  = typeof rawAlt  === 'object' ? (rawAlt.fa  || '') : (rawAlt  || '');
            el('side_alt_en').value  = typeof rawAlt  === 'object' ? (rawAlt.en  || '') : '';
            el('side_desc_fa').value = typeof rawDesc === 'object' ? (rawDesc.fa || '') : (rawDesc || '');
            el('side_desc_en').value = typeof rawDesc === 'object' ? (rawDesc.en || '') : '';

            el('side_save_status').textContent  = 'تغییرات به صورت خودکار ذخیره می‌شوند.';
            el('side_save_status').className    = 'text-muted font-11 font-italic';

            // Copy URL button
            el('copy_url_btn').onclick = function () {
                if (navigator.clipboard && url) {
                    navigator.clipboard.writeText(url).then(function () {
                        el('copy_url_btn').textContent = 'کپی شد ✓';
                        setTimeout(function () {
                            el('copy_url_btn').innerHTML = '<i class="dw dw-copy mr-1"></i> کپی پیوند';
                        }, 2000);
                    });
                }
            };
        }

        // ── Update footer bar + insert button state ────────────────────
        function updateFooter() {
            var insertBtn = el('insert_btn');
            var emptyEl   = el('side_empty');
            var detEl     = el('side_details');
            var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                var count = Object.keys(selectedItems).length;
                if (count > 0) {
                    el('footer_summary').innerHTML = '<span class="text-blue font-weight-bold">' + count + '</span> تصویر برگزیده شده است.';
                    insertBtn.removeAttribute('disabled');
                    insertBtn.innerHTML = '<i class="dw dw-check mr-1"></i> افزودن به گالری (' + count + ' مورد)';
                } else {
                    el('footer_summary').textContent = 'هیچ تصویری برگزیده نشده است.';
                    insertBtn.setAttribute('disabled', 'disabled');
                    insertBtn.innerHTML = '<i class="dw dw-check mr-1"></i> افزودن به گالری';
                    if (emptyEl) {
                        emptyEl.style.setProperty('display', 'flex', 'important');
                        emptyEl.classList.remove('msp-side-empty-hidden');
                        emptyEl.classList.remove('d-none');
                        emptyEl.classList.add('d-flex');
                    }
                    if (detEl) {
                        detEl.style.setProperty('display', 'none', 'important');
                        detEl.classList.add('msp-side-details-hidden');
                        detEl.classList.add('d-none');
                    }
                }
            } else {
                if (selectedMedia) {
                    el('footer_summary').innerHTML =
                        '<span class="text-blue font-weight-bold">پرونده برگزیده:</span> ' +
                        esc(selectedMedia.file_name || selectedMedia.name || '') +
                        ' (' + fmtBytes(selectedMedia.size) + ')';
                    insertBtn.removeAttribute('disabled');
                } else {
                    el('footer_summary').textContent = 'هیچ تصویری برگزیده نشده است.';
                    insertBtn.setAttribute('disabled', 'disabled');
                    if (emptyEl) {
                        emptyEl.style.setProperty('display', 'flex', 'important');
                        emptyEl.classList.remove('msp-side-empty-hidden');
                        emptyEl.classList.remove('d-none');
                        emptyEl.classList.add('d-flex');
                    }
                    if (detEl) {
                        detEl.style.setProperty('display', 'none', 'important');
                        detEl.classList.add('msp-side-details-hidden');
                        detEl.classList.add('d-none');
                    }
                }
            }
        }

        // ── Debounced auto-save SEO data ───────────────────────────────
        function queueSave() {
            var targetMedia = MULTIPLE ? null : selectedMedia;
            if (!targetMedia) {
                // In multiple mode, save on active sidebar item if loaded
                var activeId = el('side_id').textContent.replace('#', '').trim();
                targetMedia = mediaMap[activeId];
            }
            if (!targetMedia) return;

            el('side_save_status').innerHTML  = '<i class="dw dw-refresh1 fa-spin text-primary"></i> در حال ذخیره...';
            el('side_save_status').className  = 'text-primary font-11 font-weight-bold';
            clearTimeout(saveTimer);
            saveTimer = setTimeout(function () {
                performSave(targetMedia);
            }, 600);
        }

        function performSave(targetMedia) {
            if (!targetMedia) return;
            var payload = {
                name:        el('side_name').value,
                alt:        { fa: el('side_alt_fa').value,  en: el('side_alt_en').value },
                description:{ fa: el('side_desc_fa').value, en: el('side_desc_en').value },
            };
            fetchJson(API_BASE + '/' + targetMedia.id, {
                method: 'PUT',
                body:   JSON.stringify(payload),
            })
            .then(function (res) {
                if (res && res.success) {
                    el('side_save_status').innerHTML = '<i class="dw dw-check text-success"></i> ذخیره شد ✓';
                    el('side_save_status').className = 'text-success font-11 font-weight-bold';
                    targetMedia.name = payload.name;
                    targetMedia.custom_properties = targetMedia.custom_properties || {};
                    targetMedia.custom_properties.alt         = payload.alt;
                    targetMedia.custom_properties.description = payload.description;

                    var card = el('media_grid').querySelector('[data-id="' + targetMedia.id + '"]');
                    if (card && payload.name) {
                        var t = card.querySelector('.mgr-title');
                        if (t) { t.textContent = payload.name; t.title = payload.name; }
                    }
                } else {
                    el('side_save_status').textContent = 'خطا: ' + ((res && res.message) || 'خطای سرور');
                    el('side_save_status').className   = 'text-danger font-11';
                }
            })
            .catch(function () {
                el('side_save_status').textContent = 'خطا در ارتباط با سرور.';
                el('side_save_status').className   = 'text-danger font-11';
            });
        }

        // ── Delete media item ──────────────────────────────────────────
        function deleteMedia() {
            var activeId = el('side_id').textContent.replace('#', '').trim();
            var targetMedia = mediaMap[activeId] || selectedMedia;
            if (!targetMedia) return;
            if (!confirm('آیا از حذف این پرونده از سرور مطمئن هستید؟ این عمل غیرقابل بازگشت است.')) return;

            fetchJson(API_BASE + '/' + targetMedia.id, { method: 'DELETE' })
                .then(function (res) {
                    if (res && res.success) {
                        var card = el('media_grid').querySelector('[data-id="' + targetMedia.id + '"]');
                        if (card) card.remove();
                        delete mediaMap[targetMedia.id];
                        var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                            delete selectedItems[targetMedia.id];
                        } else {
                            selectedMedia = null;
                        }
                        updateFooter();
                    } else {
                        alert('خطا در حذف پرونده: ' + ((res && res.message) || 'خطای سرور'));
                    }
                })
                .catch(function () { alert('عدم ارتباط با سرور.'); });
        }

        // ── Insert selected media into parent form ─────────────────────
        function insertMedia() {
            var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (pickerCallback) {
                var cb = pickerCallback;
                pickerCallback = null;
                var result = null;

                if (isMulti) {
                    var selectedIds = Object.keys(selectedItems);
                    result = selectedIds.map(function (mId) {
                        var m = selectedItems[mId] || mediaMap[mId] || {};
                        var cp = m.custom_properties || {};
                        var rawAlt = cp.alt || cp.alt_text || (cp.seo && cp.seo.alt_text) || '';
                        var altStr = typeof rawAlt === 'object' ? (rawAlt.fa || rawAlt.en || '') : String(rawAlt || '');
                        var rawDesc = cp.description || cp.caption || (cp.seo && cp.seo.caption) || '';
                        var capStr = typeof rawDesc === 'object' ? (rawDesc.fa || rawDesc.en || '') : String(rawDesc || '');
                        return {
                            id: m.id || mId,
                            mediaId: m.id || mId,
                            url: m.url || m.original_url || m.preview_url || getThumb(m) || '',
                            alt: altStr || m.name || m.file_name || '',
                            caption: capStr || '',
                            name: m.name || m.file_name || '',
                        };
                    });
                } else {
                    var target = selectedMedia;
                    if (!target) {
                        var ids = Object.keys(selectedItems);
                        if (ids.length > 0) target = selectedItems[ids[0]];
                    }
                    if (target) {
                        var cp = target.custom_properties || {};
                        var rawAlt = cp.alt || cp.alt_text || (cp.seo && cp.seo.alt_text) || '';
                        var altStr = typeof rawAlt === 'object' ? (rawAlt.fa || rawAlt.en || '') : String(rawAlt || '');
                        var rawDesc = cp.description || cp.caption || (cp.seo && cp.seo.caption) || '';
                        var capStr = typeof rawDesc === 'object' ? (rawDesc.fa || rawDesc.en || '') : String(rawDesc || '');
                        result = {
                            id: target.id,
                            mediaId: target.id,
                            url: target.url || target.original_url || target.preview_url || getThumb(target) || '',
                            alt: altStr || target.name || target.file_name || '',
                            caption: capStr || '',
                            name: target.name || target.file_name || '',
                        };
                    }
                }

                if (result) {
                    try {
                        cb(result);
                    } catch (e) {
                        console.error('[MediaSelector] picker callback error:', e);
                    }
                }

                if (document.activeElement && typeof document.activeElement.blur === 'function') {
                    document.activeElement.blur();
                }
                $('#' + ID + '_modal').modal('hide');
                return;
            }

            if (isMulti) {
                var selectedIds = Object.keys(selectedItems);
                if (selectedIds.length === 0) return;

                var inputsContainer = el('inputs_container');
                var galleryGrid     = el('gallery_grid');
                var addTile         = el('add_tile');

                // 1. Clear existing cards (except the addTile)
                var existingCards = galleryGrid.querySelectorAll('.gallery-preview-card');
                existingCards.forEach(function (c) { c.remove(); });
                inputsContainer.innerHTML = '';

                // 2. Insert new cards and hidden inputs
                selectedIds.forEach(function (mId) {
                    var m = selectedItems[mId] || mediaMap[mId] || {};
                    var url = m.url || m.original_url || m.preview_url || getThumb(m) || '';
                    var name = m.file_name || m.name || 'تصویر';

                    // Hidden input
                    var hiddenInp = document.createElement('input');
                    hiddenInp.type = 'hidden';
                    hiddenInp.name = INSTANCE_INPUT_NAME + '[]';
                    hiddenInp.value = mId;
                    hiddenInp.setAttribute('data-media-id', mId);
                    inputsContainer.appendChild(hiddenInp);

                    // Preview card
                    var card = document.createElement('div');
                    card.className = 'gallery-preview-card position-relative rounded overflow-hidden shadow-sm';
                    card.id = ID + '_gal_card_' + mId;
                    card.setAttribute('data-media-id', mId);
                    card.setAttribute('data-url', url);
                    card.setAttribute('data-name', name);
                    card.style.cssText = 'width:105px;height:105px;border:1px solid #ced4da;background:#fff;flex-shrink:0;';
                    card.innerHTML = `
                        <img src="${esc(url)}" alt="${esc(name)}" style="width:100%;height:100%;display:block;" onerror="this.onerror=null; this.src='/vendors/images/img2.jpg';">
                        <button type="button"
                                class="btn btn-danger btn-xs position-absolute rounded-circle p-0"
                                style="top:4px;right:4px;width:22px;height:22px;line-height:20px;text-align:center;font-size:13px;opacity:.9;z-index:2;"
                                data-ms-action="remove"
                                data-media-id="${esc(mId)}"
                                title="حذف این تصویر">
                            &times;
                        </button>
                    `;
                    galleryGrid.insertBefore(card, addTile);
                });

                // Update counter and clear button
                var countEl = el('gallery_count');
                if (countEl) {
                    countEl.textContent = selectedIds.length + ' تصویر در گالری' + (MAX_ITEMS ? ' (حداکثر ' + MAX_ITEMS + ' تصویر)' : '');
                }
                var clearBtn = el('gallery_clear_btn');
                if (clearBtn) clearBtn.classList.remove('d-none');

                // Trigger change event
                galleryGrid.dispatchEvent(new Event('change', { bubbles: true }));
                galleryGrid.dispatchEvent(new CustomEvent('media:gallery_updated', { detail: { ids: selectedIds }, bubbles: true }));

                // Prevent aria-hidden focus warning
                if (document.activeElement && typeof document.activeElement.blur === 'function') {
                    document.activeElement.blur();
                }
                $('#' + ID + '_modal').modal('hide');
            } else {
                // Single item insert
                if (!selectedMedia) return;
                var url = selectedMedia.url || selectedMedia.original_url || selectedMedia.preview_url || getThumb(selectedMedia) || '';

                el('input').value                   = selectedMedia.id;
                el('preview_img').src               = url;
                el('preview_name').textContent      = selectedMedia.file_name || selectedMedia.name || 'رسانه انتخاب‌شده';
                el('preview_meta').textContent      = 'شناسه: ' + selectedMedia.id + ' | ' + fmtBytes(selectedMedia.size);
                el('filled_state').classList.remove('d-none');
                el('empty_state').classList.add('d-none');

                var hiddenInput = el('input');
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                hiddenInput.dispatchEvent(new CustomEvent('media:selected', { detail: selectedMedia, bubbles: true }));

                // Prevent aria-hidden focus warning
                if (document.activeElement && typeof document.activeElement.blur === 'function') {
                    document.activeElement.blur();
                }
                $('#' + ID + '_modal').modal('hide');
            }
        }

        // ── Remove single item from gallery ────────────────────────────
        function removeGalleryItem(itemId) {
            delete selectedItems[itemId];
            var card = el('gal_card_' + itemId);
            if (card) card.remove();

            var hiddenInp = document.querySelector('#' + ID + '_inputs_container input[data-media-id="' + itemId + '"]');
            if (hiddenInp) hiddenInp.remove();

            var remaining = Object.keys(selectedItems).length;
            var countEl = el('gallery_count');
            if (countEl) {
                countEl.textContent = remaining > 0 ? (remaining + ' تصویر در گالری' + (MAX_ITEMS ? ' (حداکثر ' + MAX_ITEMS + ' تصویر)' : '')) : 'هیچ تصویری در گالری وجود ندارد.';
            }
            var clearBtn = el('gallery_clear_btn');
            if (clearBtn && remaining === 0) {
                clearBtn.classList.add('d-none');
            }

            var galleryGrid = el('gallery_grid');
            if (galleryGrid) {
                galleryGrid.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        // ── Clear selection from form ──────────────────────────────────
        function clearSelection() {
            var isMulti = pickerCallback ? pickerMultiple : MULTIPLE;

            if (isMulti) {
                selectedItems = {};
                var inputsContainer = el('inputs_container');
                if (inputsContainer) inputsContainer.innerHTML = '';

                var galleryGrid = el('gallery_grid');
                if (galleryGrid) {
                    var existingCards = galleryGrid.querySelectorAll('.gallery-preview-card');
                    existingCards.forEach(function (c) { c.remove(); });
                    galleryGrid.dispatchEvent(new Event('change', { bubbles: true }));
                }

                var countEl = el('gallery_count');
                if (countEl) countEl.textContent = 'هیچ تصویری در گالری وجود ندارد.';
                var clearBtn = el('gallery_clear_btn');
                if (clearBtn) clearBtn.classList.add('d-none');
            } else {
                el('input').value                = '';
                el('preview_img').src            = '';
                el('filled_state').classList.add('d-none');
                el('empty_state').classList.remove('d-none');
                selectedMedia = null;
                updateFooter();
                if (el('side_empty')) {
                    el('side_empty').style.setProperty('display', 'flex', 'important');
                    el('side_empty').classList.remove('msp-side-empty-hidden');
                    el('side_empty').classList.remove('d-none');
                    el('side_empty').classList.add('d-flex');
                }
                if (el('side_details')) {
                    el('side_details').style.setProperty('display', 'none', 'important');
                    el('side_details').classList.add('msp-side-details-hidden');
                    el('side_details').classList.add('d-none');
                }
                el('input').dispatchEvent(new Event('change',  { bubbles: true }));
                el('input').dispatchEvent(new CustomEvent('media:cleared', { detail: { id: ID }, bubbles: true }));
            }
        }

        // ── Utilities ──────────────────────────────────────────────────
        function fetchJson(url, opts) {
            opts = opts || {};
            return fetch(url, {
                credentials: 'same-origin',
                headers: Object.assign({
                    'Accept':           'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':     CSRF,
                    'Content-Type':     'application/json',
                }, opts.headers || {}),
                method: opts.method || 'GET',
                body:   opts.body   || undefined,
            }).then(function (res) {
                if (!res.ok) {
                    return res.text().then(function (text) {
                        throw new Error('HTTP ' + res.status + ': ' + text.substring(0, 200));
                    });
                }
                return res.json();
            });
        }

        function bindEvent(elem, event, handler) {
            if (elem) elem.addEventListener(event, handler);
        }

        function isImage(mime) {
            return !mime || mime.indexOf('image/') === 0;
        }

        function getThumb(item) {
            if (!item) return '';
            if (item.conversions) {
                if (item.conversions.thumb) return item.conversions.thumb;
                if (item.conversions.preview) return item.conversions.preview;
            }
            if (item.thumb_url) return item.thumb_url;
            if (item.generated_conversions && item.generated_conversions.preview && item.preview_url) {
                return item.preview_url;
            }
            return item.preview_url || item.url || item.original_url || '';
        }

        function fmtBytes(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            var k = 1024, s = ['B','KB','MB','GB'], i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + s[i];
        }

        function esc(str) {
            return String(str || '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        init();
    } // end createInstance

    window.MediaSelectorManager._initializers[ORIG_ID] = function (newId) {
        createInstance(newId);
    };

    function bootstrap() {
        if (typeof $ === 'undefined' || typeof $.fn.modal === 'undefined') {
            setTimeout(bootstrap, 50);
            return;
        }
        createInstance(ORIG_ID);
    }

    bootstrap();

})();
</script>
@endpush
