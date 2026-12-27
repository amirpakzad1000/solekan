{{-- Section Create/Edit Modal --}}
<div class="modal fade" id="sectionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">
                    <span class="js-section-modal-title">افزودن بخش جدید</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="بستن">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="sectionForm"
                  method="post"
                  action="{{ route('admin.services.sections.store', $service) }}"
                  data-store-url="{{ route('admin.services.sections.store', $service) }}"
                  enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="sectionFormMethod" value="POST">

                <div class="modal-body">
                    <div class="modal-body">

                        <div class="tab">

                            <ul class="nav nav-pills justify-content-start" role="tablist">

                                <li class="nav-item">
                                    <a class="nav-link active text-blue"
                                       data-toggle="tab"
                                       href="#section_fa"
                                       role="tab">
                                        فارسی
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link text-blue"
                                       data-toggle="tab"
                                       href="#section_en"
                                       role="tab">
                                        English
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link text-blue"
                                       data-toggle="tab"
                                       href="#section_settings"
                                       role="tab">
                                        تنظیمات
                                    </a>
                                </li>

                            </ul>


                            <div class="tab-content">

                                <!-- تب فارسی -->
                                <div class="tab-pane fade show active" id="section_fa" role="tabpanel">
                                    <div class="pd-20">
                                        <div class="form-group">
                                            <label>عنوان فارسی</label>
                                            <input class="form-control"
                                                   name="title_fa"
                                                   id="sec_title_fa"
                                                   value="{{ old('title_fa') }}">
                                        </div>
                                        <div class="form-group">
                                            <label>عنوان فارسی</label>
                                            <input class="form-control"
                                                   name="subtitle_fa"
                                                   id="sec_subtitle_fa"
                                                   value="{{ old('subtitle_fa') }}">
                                        </div>

                                        <div class="form-group">
                                            <label>توضیحات فارسی</label>
                                            <textarea class="form-control"
                                                      name="description_fa"
                                                      id="sec_description_fa"
                                                      rows="3">{{ old('description_fa') }}</textarea>
                                        </div>
                                    </div>
                                </div>


                                <!-- تب انگلیسی -->
                                <div class="tab-pane fade" id="section_en" role="tabpanel">
                                    <div class="pd-20">

                                        <div class="form-group">
                                            <label>Title (English)</label>
                                            <input class="form-control"
                                                   name="title_en"
                                                   id="sec_title_en"
                                                   value="{{ old('title_en') }}">
                                        </div>
                                        <div class="form-group">
                                            <label>Sub Title (English)</label>
                                            <input class="form-control"
                                                   name="subtitle_en"
                                                   id="sec_subtitle_en"
                                                   value="{{ old('subtitle_en') }}">
                                        </div>

                                        <div class="form-group">
                                            <label>Description (English)</label>
                                            <textarea class="form-control"
                                                      name="description_en"
                                                      id="sec_description_en"
                                                      rows="3">{{ old('description_en') }}</textarea>
                                        </div>
                                    </div>
                                </div>


                                <!-- تب تنظیمات -->
                                <div class="tab-pane fade" id="section_settings" role="tabpanel">
                                    <div class="pd-20">

                                        <div class="row">

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>نوع بخش</label>
                                                    <select class="form-control" name="type" id="sec_type">
                                                        <option value="intro" {{ old('type') == 'intro' ? 'selected' : '' }}>معرفی</option>
                                                        <option value="features" {{ old('type') == 'features' ? 'selected' : '' }}>ویژگی‌ها</option>
                                                        <option value="faq" {{ old('type') == 'faq' ? 'selected' : '' }}>FAQ</option>
                                                        <option value="gallery" {{ old('type') == 'gallery' ? 'selected' : '' }}>گالری</option>
                                                        <option value="default" {{ old('type') == 'default' ? 'selected' : '' }}>سایر</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>ترتیب نمایش</label>
                                                    <input class="form-control"
                                                           name="order"
                                                           id="sec_order"
                                                           type="number"
                                                           value="{{ old('order') }}">
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>وضعیت</label>
                                                    <select class="form-control" name="status" id="sec_status">
                                                        <option value="1" {{ old('status',1) == 1 ? 'selected' : '' }}>فعال</option>
                                                        <option value="0" {{ old('status') == 0 ? 'selected' : '' }}>غیرفعال</option>
                                                    </select>
                                                </div>
                                            </div>

                                        </div>


                                        <div class="form-group">
                                            <x-media-selector
                                                name="featured_image_id"
                                                id="sec_modal_featured_image_id"
                                                label="تصویر بخش"
                                                collection="services"
                                                button-text="انتخاب یا بارگذاری تصویر بخش"
                                            />
                                        </div>

                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save ml-1"></i>
                        <span class="js-section-modal-submit-text">ذخیره بخش</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


