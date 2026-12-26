@php
    $faqLocale = $faqLocale ?? null;
    $faqPrefix = $faqLocale ? 'faqs[' . $faqLocale . ']' : 'faqs';
    $faqKey = $faqLocale ? 'faqs.' . $faqLocale : 'faqs';
    $fallbackRows = $faqLocale && old('faq_present.' . $faqLocale) !== null ? [] : ($faqItems ?? []);
    $rows = ($useOldFaqs ?? true) ? old($faqKey, $fallbackRows) : ($faqItems ?? []);
    $rows = is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
@endphp
<div data-faq-editor data-faq-prefix="{{ $faqPrefix }}">
    @if($faqLocale)
        <input type="hidden" name="faq_present[{{ $faqLocale }}]" value="1">
    @endif
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">{{ isset($faqLanguage) ? 'سوالات ' . $faqLanguage : 'سوالات متداول' }} <small class="text-muted">(حداکثر ۲۰ مورد)</small></h5>
        <button type="button" class="btn btn-sm btn-outline-primary" data-faq-action="add">افزودن سؤال</button>
    </div>
    <p class="text-muted small">با دکمه‌های بالا و پایین ترتیب نمایش را تغییر دهید. سؤال و پاسخ را به‌صورت متن ساده وارد کنید.</p>
    @error($faqKey)<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    @if($faqLocale === 'en')<p class="text-muted small">برای ثبت سوالات انگلیسی، عنوان انگلیسی مقاله لازم است.</p>@endif
    <div data-faq-list>
        @foreach($rows as $i => $item)
            <details class="border rounded p-3 mb-2" data-faq-row @if($errors->has($faqKey . '.' . $i) || $errors->has($faqKey . '.' . $i . '.question') || $errors->has($faqKey . '.' . $i . '.answer')) open @endif>
                <summary>{{ is_string($item['question'] ?? null) && $item['question'] !== '' ? $item['question'] : 'سؤال جدید' }}</summary>
                <div class="form-group mt-3">
                    <label class="d-block">سؤال
                    <input type="text" name="{{ $faqPrefix }}[{{ $i }}][question]" value="{{ is_string($item['question'] ?? null) ? $item['question'] : '' }}" maxlength="255" class="form-control" dir="{{ $faqLocale === 'en' ? 'ltr' : 'rtl' }}" data-faq-field="question">
                    </label>
                    @error($faqKey . '.' . $i . '.question')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="d-block">پاسخ
                    <textarea name="{{ $faqPrefix }}[{{ $i }}][answer]" maxlength="4000" rows="3" class="form-control" data-faq-field="answer" dir="{{ $faqLocale === 'en' ? 'ltr' : 'rtl' }}">{{ is_string($item['answer'] ?? null) ? $item['answer'] : '' }}</textarea>
                    </label>
                    @error($faqKey . '.' . $i . '.answer')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                @error($faqKey . '.' . $i)<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="up">بالا</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="down">پایین</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-faq-action="remove">حذف سؤال</button>
            </details>
        @endforeach
    </div>
    <template data-faq-template>
        <details open class="border rounded p-3 mb-2" data-faq-row>
            <summary>سؤال جدید</summary>
            <div class="form-group mt-3">
                <label class="d-block">سؤال
                <input type="text" maxlength="255" class="form-control" dir="{{ $faqLocale === 'en' ? 'ltr' : 'rtl' }}" data-faq-field="question">
                </label>
            </div>
            <div class="form-group">
                <label class="d-block">پاسخ
                <textarea maxlength="4000" rows="3" class="form-control" dir="{{ $faqLocale === 'en' ? 'ltr' : 'rtl' }}" data-faq-field="answer"></textarea>
                </label>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="up">بالا</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="down">پایین</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-faq-action="remove">حذف سؤال</button>
        </details>
    </template>
</div>

@once
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-faq-editor]').forEach(function (editor) {
        const list = editor.querySelector('[data-faq-list]');
        const template = editor.querySelector('[data-faq-template]');
        const reindex = function () {
            list.querySelectorAll('[data-faq-row]').forEach(function (row, index) {
                row.querySelectorAll('[data-faq-field]').forEach(function (field) {
                    field.name = editor.dataset.faqPrefix + '[' + index + '][' + field.dataset.faqField + ']';
                });
            });
            editor.querySelector('[data-faq-action="add"]').disabled = list.children.length >= 20;
            Array.from(list.children).forEach(function (row, index, rows) {
                row.querySelector('[data-faq-action="up"]').disabled = index === 0;
                row.querySelector('[data-faq-action="down"]').disabled = index === rows.length - 1;
            });
        };
        editor.addEventListener('article:restore-faqs', function (event) {
            if (!Array.isArray(event.detail)) return;
            list.replaceChildren();
            event.detail.slice(0, 20).forEach(function (item) {
                const row = template.content.cloneNode(true);
                row.querySelector('[data-faq-field="question"]').value = item.question || '';
                row.querySelector('[data-faq-field="answer"]').value = item.answer || '';
                row.querySelector('summary').textContent = item.question || 'سؤال جدید';
                list.appendChild(row);
            });
            reindex();
        });
        editor.addEventListener('click', function (event) {
            const button = event.target.closest('[data-faq-action]');
            if (!button) return;
            const row = button.closest('[data-faq-row]');
            switch (button.dataset.faqAction) {
                case 'add':
                    if (list.children.length < 20) {
                        list.appendChild(template.content.cloneNode(true));
                        list.lastElementChild.querySelector('[data-faq-field="question"]').focus();
                    }
                    break;
                case 'remove':
                    if (row) {
                        const next = row.nextElementSibling || row.previousElementSibling;
                        row.remove();
                        (next ? next.querySelector('summary') : editor.querySelector('[data-faq-action="add"]')).focus();
                    }
                    break;
                case 'up': if (row?.previousElementSibling) list.insertBefore(row, row.previousElementSibling); break;
                case 'down': if (row?.nextElementSibling) list.insertBefore(row.nextElementSibling, row); break;
            }
            reindex();
            editor.dispatchEvent(new CustomEvent('article:changed', { bubbles: true }));
        });
        editor.addEventListener('input', function (event) {
            if (event.target.dataset.faqField === 'question') {
                event.target.closest('[data-faq-row]').querySelector('summary').textContent = event.target.value || 'سؤال جدید';
            }
        });
        reindex();
    });
});
</script>
@endpush
@endonce
