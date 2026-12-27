<div class="tab-pane fade" id="setting_tab">

    <div class="pd-20">

        <div class="card">
            <div class="card-header">
                <strong>ترجمه فارسی سرویس</strong>
            </div>

            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>قیمت</label>
                            <input class="form-control" name="price" type="number" step="0.01"
                                   value="{{ old('price',$service->price) }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>دسته‌بندی</label>
                            <select class="form-control" name="category_id">
                                <option value="">انتتخاب کنید</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}" @selected(old('category_id', $service->category_id) == $c->id)>
                                        {{ $c->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            @php($curStatus = is_object($service->status) ? $service->status->value : ($service->status ?? 'published'))
                            <label>وضعیت</label>
                            <select class="form-control" name="status">
                                <option value="published" @selected(old('status', $curStatus) == 'published')>منتشر</option>
                                <option value="draft" @selected(old('status', $curStatus) == 'draft')>پیش‌نویس</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">

                    <div class="col-md-6">
                        <!-- ================= بخش ۱: انتخاب یا بارگذاری بنر (Banner) ================= -->
                        <div class="form-group mb-4">
                            <x-media-selector
                                name="banner_id"
                                id="service_banner_id"
                                label="تصویر بنر خدمت (Banner)"
                                collection="services"
                                button-text="انتخاب یا بارگذاری بنر خدمت"
                                :value="old('banner_id', $service->banner_id ?? null)"
                                :preview-url="$service->banner_url ?? null"
                            />
                        </div>

                        <!-- ================= بخش ۲: انتخاب یا بارگذاری تصویر شاخص ================= -->
                        <div class="form-group mb-4">
                            <x-media-selector
                                name="featured_image_id"
                                id="service_featured_image_id"
                                label="تصویر شاخص خدمت"
                                collection="services"
                                button-text="انتخاب یا بارگذاری تصویر خدمت"
                                :value="old('featured_image_id', $service->featured_image_id ?? null)"
                                :preview-url="$service->featured_image_url ?? null"
                            />
                        </div>

                        <!-- ================= بخش ۲.۵: انتخاب یا بارگذاری آیکون خدمت ================= -->
                        <div class="form-group mb-4">
                            <x-media-selector
                                name="icon_id"
                                id="service_icon_id"
                                label="آیکون / تصویر کوچک خدمت (Icon)"
                                collection="services"
                                button-text="انتخاب یا بارگذاری آیکون خدمت"
                                accept="image/*"
                                :value="old('icon_id', $service->icon_id ?? null)"
                                :preview-url="$service->icon_url ?? null"
                            />
                        </div>

                    </div>


                    <div class="col-md-6">
                        <!-- ================= بخش ۳: ویدیوی پیش‌نمایش هاور (Demo Video) ================= -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold">
                                <i class="fa fa-play-circle text-primary"></i> ویدیوی پیش‌نمایش کارت (هاور صفحه اصلی)
                            </label>
                            @php($demoVideoMedia = $service->exists ? $service->getFirstMedia('demo_video') : null)
                            @if($demoVideoMedia && file_exists($demoVideoMedia->getPath()))
                                <div class="mb-3 p-2 border rounded bg-light">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="badge badge-success"><i class="fa fa-check"></i> ویدیوی فعلی ذخیره شده</span>
                                        <small class="text-muted">{{ number_format($demoVideoMedia->size / 1024 / 1024, 2) }} MB</small>
                                    </div>
                                    <video src="{{ $demoVideoMedia->getUrl() }}" controls style="max-width: 100%; max-height: 180px; border-radius: 6px;" preload="metadata"></video>
                                    <p class="text-muted small mt-1 mb-0">با انتخاب فایل جدید، این ویدیو به صورت خودکار جایگزین خواهد شد.</p>
                                </div>
                            @endif

                            <div id="demoVideoUploadArea-{{ $formUid }}" class="image-upload-area" style="border: 2px dashed #007bff; background: rgba(0, 123, 255, 0.03); padding: 20px; text-align: center; border-radius: 8px; cursor: pointer;">
                                <i class="fa fa-cloud-upload fa-2x text-primary mb-2 d-block"></i>
                                <div>برای انتخاب یا رهاسازی ویدیوی دمو کلیک/دراگ کنید</div>
                                <small class="text-muted">فرمت‌های مجاز: MP4, WebM (حداکثر 50MB)</small>
                            </div>
                            <input class="form-control d-none" type="file" id="demoVideoInput-{{ $formUid }}" name="demo_video" accept="video/mp4,video/webm,video/quicktime">

                            <div id="demoVideoPreview-{{ $formUid }}" class="gallery-preview mt-2"></div>
                            <div id="demoVideoAlert-{{ $formUid }}"></div>
                        </div>

                        <div class="form-group mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="font-weight-bold font-14 mb-0 text-dark">
                                    <i class="fa fa-images text-primary mr-1"></i> گالری تصاویر سرویس
                                </label>
                                @if($service->exists)
                                    <a href="{{ route('admin.services.media.index', $service->id) }}"
                                       class="btn btn-outline-info btn-xs" target="_blank">
                                        <i class="fa fa-external-link"></i> صفحه اختصاصی مدیریت رسانه
                                    </a>
                                @endif
                            </div>
                            <x-media-selector
                                name="gallery_ids"
                                id="service_gallery_ids"
                                label=""
                                collection="services"
                                button-text="انتخاب یا بارگذاری تصاویر گالری"
                                :multiple="true"
                                :values="old('gallery_ids', $service->gallery_ids ?? [])"
                                :previews="$service->gallery_previews ?? []"
                            />
                            <small class="form-text text-muted mt-1">تصاویر گالری را از کتابخانه رسانه انتخاب یا مستقیماً بارگذاری کنید.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
