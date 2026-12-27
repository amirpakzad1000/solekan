{{-- Section Form Modal (Add / Edit)
     Variables: $portfolio, $editMode (bool)
--}}
@php
    $modalId    = $editMode ? 'editSectionModal'   : 'addSectionModal';
    $formId     = $editMode ? 'edit-section-form'  : 'add-section-form';
    $prefix     = $editMode ? 'edit'               : 'add';
    $modalTitle = $editMode ? 'ویرایش بخش'         : 'افزودن بخش جدید';
    $btnLabel   = $editMode ? 'ذخیره تغییرات'      : 'افزودن بخش';
    $formAction = $editMode
        ? '#'   
        : route('admin.portfolios.sections.store', $portfolio->id);
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog"
     aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="{{ $formId }}" action="{{ $formAction }}"
                  method="POST" enctype="multipart/form-data"
                  @if($editMode)
                  data-url-pattern="{{ route('admin.portfolios.sections.update', [$portfolio->id, '__SECTION__']) }}"
                  @endif>
                @csrf
                @if($editMode) @method('PUT') @endif

                <div class="modal-header">
                    <h5 class="modal-title" id="{{ $modalId }}Label">{{ $modalTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    {{-- نوع و وضعیت --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>نوع بخش <span class="text-danger">*</span></label>
                                <select name="type" id="{{ $prefix }}-section-type"
                                        class="form-control section-type-select"
                                        data-prefix="{{ $prefix }}" required>
                                    <option value="">انتخاب نوع...</option>
                                    <option value="text">📝 متن</option>
                                    <option value="image">🖼️ تصویر</option>
                                    <option value="video">🎬 ویدیو</option>
                                    <option value="gallery">🎨 گالری</option>
                                    <option value="quote">💬 نقل‌قول</option>
                                    <option value="features">✨ ویژگی‌ها</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>وضعیت <span class="text-danger">*</span></label>
                                <select name="status" id="{{ $prefix }}-section-status"
                                        class="form-control" required>
                                    <option value="1">منتشر شده</option>
                                    <option value="0">پیش‌نویس</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- تب‌های زبان --}}
                    <ul class="nav nav-tabs mb-3" id="{{ $prefix }}-lang-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab"
                               href="#{{ $prefix }}-lang-fa" role="tab">
                                🇮🇷 فارسی <span class="text-danger">*</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab"
                               href="#{{ $prefix }}-lang-en" role="tab">
                                🇬🇧 English
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content border border-top-0 p-3 rounded-bottom mb-3">

                        {{-- فارسی --}}
                        <div class="tab-pane fade show active" id="{{ $prefix }}-lang-fa">
                            <div class="form-group">
                                <label>عنوان فارسی <span class="text-danger">*</span></label>
                                <input type="text" name="translations[fa][title]"
                                       id="{{ $prefix }}-title-fa"
                                       class="form-control" maxlength="255" required>
                            </div>
                            {{-- فیلدهای وابسته به نوع (فارسی) --}}
                            <div class="section-type-fields" id="{{ $prefix }}-section-type-fields-fa">
                                <div class="section-type-field" data-type="text" style="display:none;">
                                    @include('portfolio::admin.sections._type_text',
                                        ['prefix' => $prefix, 'locale' => 'fa'])
                                </div>
                                <div class="section-type-field" data-type="image" style="display:none;">
                                    @include('portfolio::admin.sections._type_image_locale',
                                        ['prefix' => $prefix, 'locale' => 'fa'])
                                </div>
                                <div class="section-type-field" data-type="video" style="display:none;">
                                    {{-- description فارسی برای video --}}
                                    <div class="form-group">
                                        <label>توضیحات ویدیو (فارسی)</label>
                                        <textarea name="translations[fa][description]"
                                                  id="{{ $prefix }}-video-description"
                                                  class="form-control" rows="2"
                                                  placeholder="توضیحات فارسی ویدیو..."></textarea>
                                    </div>
                                </div>
                                <div class="section-type-field" data-type="gallery" style="display:none;">
                                    {{-- description فارسی برای gallery --}}
                                    <div class="form-group">
                                        <label>توضیحات گالری (فارسی)</label>
                                        <textarea name="translations[fa][description]"
                                                  id="{{ $prefix }}-gallery-description"
                                                  class="form-control" rows="2"
                                                  placeholder="توضیحات فارسی گالری..."></textarea>
                                    </div>
                                </div>
                                <div class="section-type-field" data-type="quote" style="display:none;">
                                    @include('portfolio::admin.sections._type_quote',
                                        ['prefix' => $prefix, 'locale' => 'fa'])
                                </div>
                                <div class="section-type-field" data-type="features" style="display:none;">
                                    @include('portfolio::admin.sections._type_features',
                                        ['prefix' => $prefix, 'locale' => 'fa'])
                                </div>
                            </div>
                        </div>

                        {{-- انگلیسی --}}
                        <div class="tab-pane fade" id="{{ $prefix }}-lang-en">
                            <div class="form-group">
                                <label>English Title</label>
                                <input type="text" name="translations[en][title]"
                                       id="{{ $prefix }}-title-en"
                                       class="form-control" maxlength="255" dir="ltr">
                            </div>
                            {{-- فیلدهای وابسته به نوع (انگلیسی) --}}
                            <div class="section-type-fields" id="{{ $prefix }}-section-type-fields-en">
                                <div class="section-type-field" data-type="text" style="display:none;">
                                    @include('portfolio::admin.sections._type_text',
                                        ['prefix' => $prefix . '_en', 'locale' => 'en'])
                                </div>
                                <div class="section-type-field" data-type="image" style="display:none;">
                                    @include('portfolio::admin.sections._type_image_locale',
                                        ['prefix' => $prefix . '_en', 'locale' => 'en'])
                                </div>
                                <div class="section-type-field" data-type="video" style="display:none;">
                                    <div class="form-group">
                                        <label>Video Description (EN)</label>
                                        <textarea name="translations[en][description]"
                                                  id="{{ $prefix }}_en-video-description"
                                                  class="form-control" rows="2" dir="ltr"
                                                  placeholder="English video description..."></textarea>
                                    </div>
                                </div>
                                <div class="section-type-field" data-type="gallery" style="display:none;">
                                    <div class="form-group">
                                        <label>Gallery Description (EN)</label>
                                        <textarea name="translations[en][description]"
                                                  id="{{ $prefix }}_en-gallery-description"
                                                  class="form-control" rows="2" dir="ltr"
                                                  placeholder="English gallery description..."></textarea>
                                    </div>
                                </div>
                                <div class="section-type-field" data-type="quote" style="display:none;">
                                    @include('portfolio::admin.sections._type_quote',
                                        ['prefix' => $prefix . '_en', 'locale' => 'en'])
                                </div>
                                <div class="section-type-field" data-type="features" style="display:none;">
                                    @include('portfolio::admin.sections._type_features',
                                        ['prefix' => $prefix . '_en', 'locale' => 'en'])
                                </div>
                            </div>
                        </div>

                    </div>{{-- end tab-content --}}

                    {{-- فیلدهای مشترک (بدون وابستگی به زبان) --}}
                    <div class="section-type-fields-shared" id="{{ $prefix }}-section-type-fields-shared">
                        <div class="section-type-field" data-type="image" style="display:none;">
                            @include('portfolio::admin.sections._type_image', ['prefix' => $prefix])
                        </div>
                        <div class="section-type-field" data-type="video" style="display:none;">
                            @include('portfolio::admin.sections._type_video', ['prefix' => $prefix])
                        </div>
                        <div class="section-type-field" data-type="gallery" style="display:none;">
                            @include('portfolio::admin.sections._type_gallery', ['prefix' => $prefix])
                        </div>
                    </div>

                </div>{{-- end modal-body --}}

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> {{ $btnLabel }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
