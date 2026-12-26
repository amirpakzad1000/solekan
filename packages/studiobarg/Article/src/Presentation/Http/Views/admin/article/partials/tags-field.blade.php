{{-- Tags: Unified Bilingual Select2 Method --}}
@php
    $fieldName = 'tags';
    $inputName = 'tags[]';
    $label = 'برچسب‌ها (دوزبانه)';
    $placeholder = 'برچسب‌ها را انتخاب کنید...';
    $helpText = 'برچسب‌های مورد نظر را انتخاب کنید، یا از طریق دکمه بالا برچسب دوزبانه جدید ایجاد نمایید.';
    $select2Class = 'custom-select2-tags-unified';

    $existingTags = isset($articleDetail) && $articleDetail ? ($articleDetail->article->tags ?? []) : [];
    $existingTags = is_array($existingTags) ? $existingTags : [];

    // Selected tags list (unified bilingual source)
    $selectedSource = $selectedTags ?? $selectedTagsFa ?? collect();
    $tagsSource = $allTags ?? $allTagsFa ?? collect();

    $selectedMap = [];
    $selectedIds = [];
    foreach ($selectedSource as $st) {
        $stId = is_object($st) ? (string) $st->id : (string) ($st['id'] ?? '');
        $stName = is_object($st) ? (string) $st->name : (string) ($st['name'] ?? $stId);
        if ($stId !== '') {
            $selectedMap[$stId] = $stName;
            $selectedIds[] = $stId;
        }
    }

    // Request old values on validation error or selected tags from DB
    $tagsValue = old($fieldName, $selectedIds);
    if (!is_array($tagsValue)) {
        $tagsValue = $tagsValue ? array_map('trim', explode(',', (string) $tagsValue)) : [];
    }
    $tagsValue = array_values(array_filter(array_map('trim', $tagsValue)));
@endphp

<div class="form-group tags-unified-group">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="weight-600 mb-0">{{ $label }}</label>
        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#quickTagModal">
            <i class="fa fa-plus-circle mr-1"></i> افزودن برچسب جدید
        </button>
    </div>

    <select
        name="{{ $inputName }}"
        id="unified-article-tags-select"
        class="form-control {{ $select2Class }}"
        multiple="multiple"
        dir="rtl"
        style="width: 100%;"
    >
        @foreach($tagsValue as $tag)
            @php
                $optLabel = $selectedMap[$tag] ?? $tag;
            @endphp
            <option value="{{ e($tag) }}" selected="selected">{{ e($optLabel) }}</option>
        @endforeach

        @if(!empty($tagsSource))
            @foreach($tagsSource as $sysTag)
                @php
                    $sId = is_object($sysTag) ? (string) $sysTag->id : (string) ($sysTag['id'] ?? '');
                    $sName = is_object($sysTag) ? (string) $sysTag->name : (string) ($sysTag['name'] ?? $sId);
                @endphp
                @if($sId !== '' && !in_array($sId, $tagsValue, true))
                    <option value="{{ e($sId) }}">{{ e($sName) }}</option>
                @endif
            @endforeach
        @endif
    </select>

    <small class="text-muted d-block mt-1">{{ $helpText }}</small>

    @error($fieldName)
    <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

{{-- Quick Create Tag Modal (rendered outside the article form via @stack('media-modals')) --}}
@push('media-modals')
<div class="modal fade" id="quickTagModal" tabindex="-1" role="dialog" aria-labelledby="quickTagModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickTagModalLabel">افزودن برچسب دوزبانه جدید</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="بستن">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="quick-tag-error-alert" class="alert alert-danger d-none"></div>

                <div class="form-group">
                    <label for="quick_tag_name_fa">نام برچسب (فارسی) <span class="text-danger">*</span></label>
                    <input type="text" id="quick_tag_name_fa" class="form-control" placeholder="مثال: دیجیتال مارکتینگ" dir="rtl">
                    <div class="invalid-feedback d-block" id="quick_tag_error_name_fa"></div>
                </div>

                <div class="form-group">
                    <label for="quick_tag_name_en">نام برچسب (انگلیسی - اختیاری)</label>
                    <input type="text" id="quick_tag_name_en" class="form-control" placeholder="e.g. Digital Marketing" dir="ltr">
                    <div class="invalid-feedback d-block" id="quick_tag_error_name_en"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" id="btn-save-quick-tag">
                    <span class="spinner-border spinner-border-sm d-none mr-1" role="status" aria-hidden="true"></span>
                    ثبت و انتخاب برچسب
                </button>
            </div>
        </div>
    </div>
</div>
@endpush

@push('js')
    <script>
        $(document).ready(function() {
            var $select = $('#unified-article-tags-select');
            if ($select.length && !$select.hasClass('select2-hidden-accessible')) {
                $select.select2({
                    tags: false,
                    placeholder: "{{ $placeholder }}",
                    dir: "rtl",
                    width: '100%',
                    language: {
                        noResults: function () {
                            return 'نتیجه‌ای یافت نشد (برای ساخت برچسب جدید از دکمه بالا استفاده کنید)';
                        }
                    }
                });
            }

            var $modal = $('#quickTagModal');
            var $saveBtn = $('#btn-save-quick-tag');
            var $spinner = $saveBtn.find('.spinner-border');
            var $nameFa = $('#quick_tag_name_fa');
            var $nameEn = $('#quick_tag_name_en');
            var $errorAlert = $('#quick-tag-error-alert');

            $modal.on('shown.bs.modal', function () {
                $nameFa.trigger('focus');
            });

            $modal.on('hidden.bs.modal', function () {
                $nameFa.val('').removeClass('is-invalid');
                $nameEn.val('').removeClass('is-invalid');
                $('#quick_tag_error_name_fa').text('');
                $('#quick_tag_error_name_en').text('');
                $errorAlert.addClass('d-none').text('');
                $saveBtn.prop('disabled', false);
                $spinner.addClass('d-none');
            });

            $saveBtn.on('click', function(e) {
                e.preventDefault();
                var nameFaVal = $.trim($nameFa.val());
                var nameEnVal = $.trim($nameEn.val());

                $nameFa.removeClass('is-invalid');
                $nameEn.removeClass('is-invalid');
                $('#quick_tag_error_name_fa').text('');
                $('#quick_tag_error_name_en').text('');
                $errorAlert.addClass('d-none').text('');

                if (!nameFaVal) {
                    $nameFa.addClass('is-invalid');
                    $('#quick_tag_error_name_fa').text('نام فارسی برچسب الزامی است.');
                    return;
                }

                $saveBtn.prop('disabled', true);
                $spinner.removeClass('d-none');

                $.ajax({
                    url: "{{ route('admin.articles.tags.quick-store') }}",
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        name_fa: nameFaVal,
                        name_en: nameEnVal
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.id) {
                            var optionLabel = response.label || response.name || nameFaVal;
                            var existingOption = $select.find("option[value='" + response.id + "']");
                            if (!existingOption.length) {
                                var newOption = new Option(optionLabel, response.id, true, true);
                                $select.append(newOption).trigger('change');
                            } else {
                                existingOption.prop('selected', true);
                                $select.trigger('change');
                            }
                            $modal.modal('hide');
                        }
                    },
                    error: function(xhr) {
                        $saveBtn.prop('disabled', false);
                        $spinner.addClass('d-none');
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            var errors = xhr.responseJSON.errors;
                            if (errors.name_fa) {
                                $nameFa.addClass('is-invalid');
                                $('#quick_tag_error_name_fa').text(errors.name_fa[0]);
                            }
                            if (errors.name_en) {
                                $nameEn.addClass('is-invalid');
                                $('#quick_tag_error_name_en').text(errors.name_en[0]);
                            }
                        } else {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'خطایی در ایجاد برچسب رخ داد.';
                            $errorAlert.removeClass('d-none').text(msg);
                        }
                    }
                });
            });
        });
    </script>
@endpush
