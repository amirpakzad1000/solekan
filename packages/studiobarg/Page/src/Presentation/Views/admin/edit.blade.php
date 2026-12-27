@extends('Dashboard::master')
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.pages.index') }}">مدیریت صفحات</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            ویرایش صفحه
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <h4 class="text-blue h4 mb-20">ویرایش صفحه: {{ $pageModel->title }}</h4>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.pages.update', $pageModel->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="form-group">
                <label for="title">عنوان صفحه <span class="text-danger">*</span></label>
                <input type="text"
                       class="form-control @error('title') is-invalid @enderror"
                       id="title"
                       name="title"
                       value="{{ old('title', $pageModel->title) }}"
                       required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="slug">نامک (URL) <span class="text-danger">*</span></label>
                <input type="text"
                       class="form-control @error('slug') is-invalid @enderror"
                       id="slug"
                       name="slug"
                       value="{{ old('slug', $pageModel->slug) }}"
                       required>
                <small class="form-text text-muted">مثال: about-us</small>
                @error('slug')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            @php
                $currentTemplate = old('template', ($pageModel->template && $pageModel->template !== 'default') ? $pageModel->template : ($pageModel->slug === 'about-us' ? 'about_us' : ($pageModel->template ?? 'default')));
            @endphp
            {{-- Page Template --}}
            <div class="form-group">
                <label for="page-template">قالب صفحه</label>
                <select class="form-control @error('template') is-invalid @enderror" id="page-template" name="template">
                    <option value="default" {{ $currentTemplate === 'default' ? 'selected' : '' }}>صفحه پیش‌فرض</option>
                    <option value="about_us" {{ $currentTemplate === 'about_us' ? 'selected' : '' }}>صفحه درباره ما</option>
                </select>
                @error('template')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="content">محتوای صفحه (پیش‌فرض)</label>
                <textarea class="form-control @error('content') is-invalid @enderror"
                          id="content"
                          name="content"
                          rows="6">{{ old('content', $pageModel->content) }}</textarea>
                @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Translations per locale --}}
            @if(!empty($supportedLocales ?? []))
                <div class="card mt-3">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" role="tablist">
                            @foreach($supportedLocales as $locale)
                                <li class="nav-item">
                                    <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#trans-{{ $locale }}" role="tab">{{ strtoupper($locale) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content">
                            @foreach($supportedLocales as $locale)
                                @php $t = $translationsByLocale[$locale] ?? []; @endphp
                                <div class="tab-pane {{ $loop->first ? 'active' : '' }}" id="trans-{{ $locale }}" role="tabpanel">
                                    <div class="form-group">
                                        <label>عنوان ({{ $locale }})</label>
                                        <input type="text" class="form-control" name="translations[{{ $locale }}][title]" value="{{ old("translations.{$locale}.title", $t['title'] ?? '') }}" maxlength="255">
                                    </div>
                                    <div class="form-group">
                                        <label>محتوای HTML ({{ $locale }})</label>
                                        <textarea class="form-control" name="translations[{{ $locale }}][body_html]" rows="6">{{ old("translations.{$locale}.body_html", $t['body_html'] ?? '') }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>عنوان SEO ({{ $locale }})</label>
                                        <input type="text" class="form-control" name="translations[{{ $locale }}][seo_title]" value="{{ old("translations.{$locale}.seo_title", $t['seo_title'] ?? '') }}" maxlength="60">
                                    </div>
                                    <div class="form-group">
                                        <label>توضیحات SEO ({{ $locale }})</label>
                                        <textarea class="form-control" name="translations[{{ $locale }}][seo_description]" rows="2" maxlength="160">{{ old("translations.{$locale}.seo_description", $t['seo_description'] ?? '') }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>نامک ترجمه ({{ $locale }}) — اختیاری</label>
                                        <input type="text" class="form-control" name="translations[{{ $locale }}][slug]" value="{{ old("translations.{$locale}.slug", $t['slug'] ?? '') }}" maxlength="255">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Media --}}
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">تصاویر شاخص و گالری</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>تصویر شاخص (Hero)</label>
                        @if(!empty($heroUrl))
                            <div class="mb-2">
                                <img src="{{ $heroUrl }}" alt="Hero" class="img-thumbnail" style="max-height: 120px;">
                                <label class="d-block mt-1">
                                    <input type="checkbox" name="remove_hero" value="1"> حذف تصویر شاخص
                                </label>
                            </div>
                        @endif
                        <input type="file" class="form-control-file" name="hero" accept="image/jpeg,image/png,image/webp">
                        <small class="form-text text-muted">JPG, PNG یا WebP — حداکثر 5 مگابایت. در صورت انتخاب فایل جدید، تصویر قبلی جایگزین می‌شود.</small>
                    </div>
                    <div class="form-group">
                        <label>گالری</label>
                        @if(!empty($galleryItems))
                            <div class="row mb-2">
                                @foreach($galleryItems as $item)
                                    <div class="col-auto mb-2">
                                        <img src="{{ $item['url'] }}" alt="" class="img-thumbnail" style="max-height: 80px;">
                                        <label class="d-block small">
                                            <input type="checkbox" name="remove_gallery_ids[]" value="{{ $item['id'] }}"> حذف
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <input type="file" class="form-control-file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <small class="form-text text-muted">افزودن تصاویر جدید. برای حذف، گزینه «حذف» زیر هر تصویر را علامت بزنید.</small>
                    </div>
                </div>
            </div>

            {{-- Section Images (About Us template) --}}
            <div class="template-panel" data-template="about_us" style="{{ $currentTemplate === 'about_us' ? '' : 'display: none;' }}">
                @include('Page::admin.templates._about_us')
            </div>

            {{-- FAQ --}}
            <div class="card mt-3" id="faq-panel">
                <div class="card-header">
                    <h5 class="card-title mb-0">سوالات متداول (FAQ)</h5>
                </div>
                <div class="card-body">
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        @foreach(($supportedLocales ?? []) as $locale)
                            <li class="nav-item">
                                <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#faq-tab-{{ $locale }}" role="tab">{{ strtoupper($locale) }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="tab-content">
                        @foreach(($supportedLocales ?? []) as $locale)
                            @php $faqItems = ($faqsByLocale[$locale] ?? []); @endphp
                            <div class="tab-pane {{ $loop->first ? 'active' : '' }}" id="faq-tab-{{ $locale }}" role="tabpanel" data-locale="{{ $locale }}">
                                <div class="faq-repeater mb-3" data-locale="{{ $locale }}">
                                    @foreach($faqItems as $idx => $item)
                                        <div class="faq-row border rounded p-3 mb-3 d-flex align-items-start" data-locale="{{ $locale }}" draggable="true">
                                            <span class="faq-drag-handle mr-2 mt-2 text-muted" style="cursor: move; user-select: none;" title="کشیدن برای تغییر ترتیب">⋮⋮</span>
                                            <div class="flex-grow-1 row">
                                                <div class="col-lg-4 form-group mb-0">
                                                    <label class="small font-weight-bold">سوال</label>
                                                    <input type="text" class="form-control form-control-sm faq-question" name="faqs[{{ $locale }}][{{ $idx }}][question]" value="{{ old("faqs.{$locale}.{$idx}.question", $item['question'] ?? '') }}" maxlength="255" placeholder="سوال">
                                                </div>
                                                <div class="col-lg-8 form-group mb-0">
                                                    <label class="small font-weight-bold">پاسخ</label>
                                                    <textarea class="form-control form-control-sm faq-answer" name="faqs[{{ $locale }}][{{ $idx }}][answer]" rows="2" placeholder="پاسخ">{{ old("faqs.{$locale}.{$idx}.answer", $item['answer'] ?? '') }}</textarea>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger faq-remove ml-2">حذف</button>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary faq-add" data-locale="{{ $locale }}">+ افزودن سوال</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="form-group text-right">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> ذخیره تغییرات
                </button>
                <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-right"></i> بازگشت
                </a>
                <a href="{{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $pageModel->slug]) }}" class="btn btn-info" target="_blank">
                    <i class="fa fa-eye"></i> مشاهده صفحه
                </a>
            </div>
        </form>
    </div>

    @push('js')
    <script>
        // ── Template switcher ──────────────────────────────────────────────────
        (function () {
            function initTemplateSwitcher() {
                var templateSelect = document.getElementById('page-template');
                if (!templateSelect) return;

                function toggleTemplatePanels() {
                    var selected = templateSelect.value;
                    document.querySelectorAll('.template-panel').forEach(function (panel) {
                        if (panel.getAttribute('data-template') === selected) {
                            panel.style.display = 'block';
                        } else {
                            panel.style.display = 'none';
                        }
                    });
                }

                templateSelect.addEventListener('change', toggleTemplatePanels);
                toggleTemplatePanels();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTemplateSwitcher);
            } else {
                initTemplateSwitcher();
            }
        })();

        // ── Slug auto-fill ─────────────────────────────────────────────────────
        document.getElementById('title').addEventListener('input', function() {
            var title = this.value;
            var slug = title.toLowerCase().replace(/[^\u0600-\u06FFa-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            document.getElementById('slug').value = slug;
        });

        (function() {
            var faqPanel = document.getElementById('faq-panel');
            if (!faqPanel) return;

            function renumberFaqRows(repeater) {
                var locale = repeater.getAttribute('data-locale');
                var rows = repeater.querySelectorAll('.faq-row');
                rows.forEach(function(row, idx) {
                    var q = row.querySelector('.faq-question');
                    var a = row.querySelector('.faq-answer');
                    if (q) q.name = 'faqs[' + locale + '][' + idx + '][question]';
                    if (a) a.name = 'faqs[' + locale + '][' + idx + '][answer]';
                });
            }

            function createFaqRow(locale) {
                var row = document.createElement('div');
                row.className = 'faq-row border rounded p-3 mb-3 d-flex align-items-start';
                row.setAttribute('data-locale', locale);
                row.setAttribute('draggable', 'true');
                row.innerHTML =
                    '<span class="faq-drag-handle mr-2 mt-2 text-muted" style="cursor: move; user-select: none;" title="کشیدن برای تغییر ترتیب">⋮⋮</span>' +
                    '<div class="flex-grow-1 row">' +
                        '<div class="col-lg-4 form-group mb-0">' +
                            '<label class="small font-weight-bold">سوال</label>' +
                            '<input type="text" class="form-control form-control-sm faq-question" maxlength="255" placeholder="سوال">' +
                        '</div>' +
                        '<div class="col-lg-8 form-group mb-0">' +
                            '<label class="small font-weight-bold">پاسخ</label>' +
                            '<textarea class="form-control form-control-sm faq-answer" rows="2" placeholder="پاسخ"></textarea>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger faq-remove ml-2">حذف</button>';

                attachDragEvents(row);
                return row;
            }

            function attachDragEvents(row) {
                row.addEventListener('dragstart', function(e) {
                    e.dataTransfer.setData('text/plain', '');
                    row.classList.add('opacity-50');
                });
                row.addEventListener('dragend', function() {
                    row.classList.remove('opacity-50');
                    var repeater = row.closest('.faq-repeater');
                    if (repeater) renumberFaqRows(repeater);
                });
                row.addEventListener('dragover', function(e) {
                    e.preventDefault();
                });
                row.addEventListener('drop', function(e) {
                    e.preventDefault();
                    var repeater = row.closest('.faq-repeater');
                    if (!repeater) return;
                    var dragRow = faqPanel.querySelector('.faq-row.opacity-50');
                    if (dragRow && dragRow !== row && repeater.contains(dragRow)) {
                        var all = Array.from(repeater.querySelectorAll('.faq-row'));
                        var i = all.indexOf(row);
                        if (i !== -1) repeater.insertBefore(dragRow, all[i] || null);
                    }
                    renumberFaqRows(repeater);
                });
            }

            // Attach drag to existing server-rendered rows
            faqPanel.querySelectorAll('.faq-row').forEach(function(row) {
                attachDragEvents(row);
            });

            // Delegated click handling for Add & Remove
            faqPanel.addEventListener('click', function(e) {
                var addBtn = e.target.closest('.faq-add');
                if (addBtn) {
                    var locale = addBtn.getAttribute('data-locale');
                    var tabPane = addBtn.closest('.tab-pane');
                    var repeater = tabPane ? tabPane.querySelector('.faq-repeater') : null;
                    if (repeater) {
                        var newRow = createFaqRow(locale);
                        repeater.appendChild(newRow);
                        renumberFaqRows(repeater);
                        var input = newRow.querySelector('.faq-question');
                        if (input) input.focus();
                    }
                    return;
                }

                var removeBtn = e.target.closest('.faq-remove');
                if (removeBtn) {
                    var row = removeBtn.closest('.faq-row');
                    if (row) {
                        var repeater = row.closest('.faq-repeater');
                        row.remove();
                        if (repeater) renumberFaqRows(repeater);
                    }
                    return;
                }
            });

            var form = faqPanel.closest('form');
            if (form) {
                form.addEventListener('submit', function() {
                    faqPanel.querySelectorAll('.faq-repeater').forEach(function(repeater) {
                        renumberFaqRows(repeater);
                    });
                });
            }
        })();
    </script>
    @endpush
@endsection
