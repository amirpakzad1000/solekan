{{-- Section Type: Image / Grow Business — Shared fields
     Variables: $prefix (string)
--}}

<div class="card mb-3">
    <div class="card-header py-2 font-weight-bold text-primary">
        <i class="fa fa-image"></i> تصویر اصلی رشد کسب‌وکار
    </div>
    <div class="card-body">

        {{-- Main Image Source Type --}}
        <div class="form-group mb-3">
            <label class="font-weight-bold">منبع تصویر اصلی <span class="text-danger">*</span></label>
            <select name="image_source_type" id="{{ $prefix }}-image-source-type" class="form-control">
                <option value="upload" selected>📁 گزینش از کتابخانه رسانه‌ها (Media Manager)</option>
                <option value="url">🔗 لینک مستقیم اینترنتی / مسیر سرور</option>
            </select>
        </div>

        {{-- Media Selector (Replaces legacy file input) --}}
        <div id="{{ $prefix }}-image-upload-section" class="image-source-section">
            <x-media-selector
                name="image_id"
                id="{{ $prefix }}_section_image_id"
                label="انتخاب یا بارگذاری تصویر اصلی"
                collection="portfolios"
                button-text="انتخاب یا بارگذاری تصویر"
            />
        </div>

        {{-- URL Input --}}
        <div id="{{ $prefix }}-image-url-section" class="image-source-section" style="display: none;">
            <div class="form-group mb-2">
                <label class="small text-muted font-weight-bold">آدرس تصویر اصلی (URL):</label>
                <input type="text" name="image"
                       id="{{ $prefix }}-image-file"
                       class="form-control" maxlength="2048"
                       placeholder="https://... یا /front/assets/img/grow/01.jpg" dir="ltr">
            </div>
            <div id="{{ $prefix }}-image-preview-wrapper" class="card card-body p-2 mt-2 bg-light text-center" style="display:none;">
                <span class="text-muted small mb-1 d-block"><i class="fa fa-eye"></i> پیش‌نمایش تصویر URL:</span>
                <div style="height: 140px; display: flex; align-items: center; justify-content: center; background: #fff; border: 1px dashed #ccc; border-radius: 4px; overflow: hidden;">
                    <img id="{{ $prefix }}-image-preview" src="" alt="پیش‌نمایش تصویر"
                         style="max-height: 130px; max-width: 100%; object-fit: contain;">
                </div>
            </div>
        </div>

    </div>
</div>

{{-- تصاویر کوچک شناور روی تصویر (Sub Images) --}}
<div class="card mb-3 border">
    <div class="card-header py-2 font-weight-bold text-dark">
        <i class="fa fa-layer-group text-info"></i> سه تصویر کوچک شناور روی تصویر اصلی
    </div>
    <div class="card-body">
        <div class="row">

            {{-- تصویر کوچک اول (Grow Shape - بالا/چپ شناور عمودی) --}}
            <div class="col-md-4 mb-3">
                <div class="card card-body p-3 bg-light h-100">
                    <label class="font-weight-bold small mb-2">
                        <i class="fa fa-image text-primary"></i> تصویر کوچک اول (بالا/چپ):
                    </label>
                    <select name="sub_image_1_source_type" id="{{ $prefix }}-sub-img1-source-type" class="form-control form-control-sm mb-2 sub-img-source-select" data-target="1" data-prefix="{{ $prefix }}">
                        <option value="default" selected>✨ پیش‌فرض قالب (طرح گرافیکی شناور)</option>
                        <option value="upload">📁 انتخاب از کتابخانه رسانه‌ها</option>
                        <option value="url">🔗 لینک URL اینترنتی</option>
                    </select>

                    <div id="{{ $prefix }}-sub-img1-upload-wrap" style="display: none;">
                        <x-media-selector
                            name="sub_image_1_id"
                            id="{{ $prefix }}_sub_image_1_id"
                            label="تصویر شناور ۱"
                            collection="portfolios"
                            button-text="انتخاب رسانه"
                        />
                    </div>

                    <div id="{{ $prefix }}-sub-img1-url-wrap" style="display: none;">
                        <input type="text" name="metadata[sub_image_1]" id="{{ $prefix }}-sub-img1-url-input"
                               class="form-control form-control-sm mb-1"
                               placeholder="https://..." dir="ltr">
                    </div>

                    {{-- پیش‌نمایش تصویر ۱ در حالت پیش‌فرض --}}
                    <div id="{{ $prefix }}-sub-img1-preview-wrap" class="text-center mt-2 p-1 bg-white border rounded" style="min-height: 70px; display: flex; align-items: center; justify-content: center;">
                        <img id="{{ $prefix }}-sub-img1-preview" src="{{ asset('front/assets/img/grow/grow-shape.png') }}"
                             alt="تصویر کوچک اول" style="max-height: 60px; max-width: 100%; object-fit: contain;">
                    </div>
                </div>
            </div>

            {{-- تصویر کوچک دوم (Frame Shape - بالا/راست چرخشی) --}}
            <div class="col-md-4 mb-3">
                <div class="card card-body p-3 bg-light h-100">
                    <label class="font-weight-bold small mb-2">
                        <i class="fa fa-image text-primary"></i> تصویر کوچک دوم (بالا/راست):
                    </label>
                    <select name="sub_image_2_source_type" id="{{ $prefix }}-sub-img2-source-type" class="form-control form-control-sm mb-2 sub-img-source-select" data-target="2" data-prefix="{{ $prefix }}">
                        <option value="default" selected>✨ پیش‌فرض قالب (نمودار رشد)</option>
                        <option value="upload">📁 انتخاب از کتابخانه رسانه‌ها</option>
                        <option value="url">🔗 لینک URL اینترنتی</option>
                    </select>

                    <div id="{{ $prefix }}-sub-img2-upload-wrap" style="display: none;">
                        <x-media-selector
                            name="sub_image_2_id"
                            id="{{ $prefix }}_sub_image_2_id"
                            label="تصویر شناور ۲"
                            collection="portfolios"
                            button-text="انتخاب رسانه"
                        />
                    </div>

                    <div id="{{ $prefix }}-sub-img2-url-wrap" style="display: none;">
                        <input type="text" name="metadata[sub_image_2]" id="{{ $prefix }}-sub-img2-url-input"
                               class="form-control form-control-sm mb-1"
                               placeholder="https://..." dir="ltr">
                    </div>

                    {{-- پیش‌نمایش تصویر ۲ در حالت پیش‌فرض --}}
                    <div id="{{ $prefix }}-sub-img2-preview-wrap" class="text-center mt-2 p-1 bg-white border rounded" style="min-height: 70px; display: flex; align-items: center; justify-content: center;">
                        <img id="{{ $prefix }}-sub-img2-preview" src="{{ asset('front/assets/img/grow/frame-shape.png') }}"
                             alt="تصویر کوچک دوم" style="max-height: 60px; max-width: 100%; object-fit: contain;">
                    </div>
                </div>
            </div>

            {{-- تصویر کوچک سوم (User Shape - پایین/راست شناور افقی) --}}
            <div class="col-md-4 mb-3">
                <div class="card card-body p-3 bg-light h-100">
                    <label class="font-weight-bold small mb-2">
                        <i class="fa fa-image text-primary"></i> تصویر کوچک سوم (پایین/راست):
                    </label>
                    <select name="sub_image_3_source_type" id="{{ $prefix }}-sub-img3-source-type" class="form-control form-control-sm mb-2 sub-img-source-select" data-target="3" data-prefix="{{ $prefix }}">
                        <option value="default" selected>✨ پیش‌فرض قالب (آمار کاربران)</option>
                        <option value="upload">📁 انتخاب از کتابخانه رسانه‌ها</option>
                        <option value="url">🔗 لینک URL اینترنتی</option>
                    </select>

                    <div id="{{ $prefix }}-sub-img3-upload-wrap" style="display: none;">
                        <x-media-selector
                            name="sub_image_3_id"
                            id="{{ $prefix }}_sub_image_3_id"
                            label="تصویر شناور ۳"
                            collection="portfolios"
                            button-text="انتخاب رسانه"
                        />
                    </div>

                    <div id="{{ $prefix }}-sub-img3-url-wrap" style="display: none;">
                        <input type="text" name="metadata[sub_image_3]" id="{{ $prefix }}-sub-img3-url-input"
                               class="form-control form-control-sm mb-1"
                               placeholder="https://..." dir="ltr">
                    </div>

                    {{-- پیش‌نمایش تصویر ۳ در حالت پیش‌فرض --}}
                    <div id="{{ $prefix }}-sub-img3-preview-wrap" class="text-center mt-2 p-1 bg-white border rounded" style="min-height: 70px; display: flex; align-items: center; justify-content: center;">
                        <img id="{{ $prefix }}-sub-img3-preview" src="{{ asset('front/assets/img/grow/user-shape.png') }}"
                             alt="تصویر کوچک سوم" style="max-height: 60px; max-width: 100%; object-fit: contain;">
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- مقادیر درصدی / عددی دو ویژگی اصلی (مشترک بین زبان‌ها) --}}
<div class="card mb-3 border">
    <div class="card-header py-2 font-weight-bold text-dark">
        <i class="fa fa-percent text-success"></i> مقادیر عددی / درصدی دو ویژگی اصلی
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-2">
                <label class="small font-weight-bold">درصد / مقدار ویژگی اول:</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="metadata[stats][0][value]"
                           id="{{ $prefix }}-image-stat0-val"
                           class="form-control"
                           placeholder="مثلاً: 85 یا 85%"
                           value="85" dir="ltr">
                    <div class="input-group-append">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <label class="small font-weight-bold">درصد / مقدار ویژگی دوم:</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="metadata[stats][1][value]"
                           id="{{ $prefix }}-image-stat1-val"
                           class="form-control"
                           placeholder="مثلاً: 15 یا 15%"
                           value="15" dir="ltr">
                    <div class="input-group-append">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
            </div>
        </div>
        <small class="text-muted"><i class="fa fa-info-circle"></i> عنوان و توضیحات این دو ویژگی را در تب‌های زبان (فارسی و English) وارد کنید.</small>
    </div>
</div>
