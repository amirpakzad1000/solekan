@if(isset($contentLinkOptions))
    @php
        // Explicit empty submission differs from an initial edit or legacy API request.
        $submittedLinks = old('related_content_present') !== null;
    @endphp
    <details class="border rounded p-3 mb-4" @if($errors->has('related_service_ids') || $errors->has('related_service_ids.*') || $errors->has('related_portfolio_ids') || $errors->has('related_portfolio_ids.*')) open @endif>
        <summary class="font-weight-bold">ارتباط با خدمات و نمونه‌کارها</summary>
        <input type="hidden" name="related_content_present" value="1">
        <p class="text-muted mt-3 mb-3">انتخاب دستی در اولویت است. موارد مرتبطِ منتشرشده بر اساس برچسب مشترک، دسته‌بندی مشترک و ارتباط واقعی خدمت با نمونه‌کار تکمیل می‌شوند. حداکثر ۱۰ انتخاب برای هر فهرست.</p>
        @foreach([
            ['related_service_ids', 'خدمات مرتبط', 'serviceOptions', 'selectedServices'],
            ['related_portfolio_ids', 'نمونه‌کارهای مرتبط', 'portfolioOptions', 'selectedPortfolios'],
        ] as [$field, $label, $optionsKey, $selectedKey])
            @php
                $candidateIds = $submittedLinks ? old($field, []) : $contentLinkOptions[$selectedKey];
                $selectedIds = is_array($candidateIds) ? array_filter($candidateIds, 'is_string') : [];
            @endphp
            <div class="form-group">
                <label for="{{ $field }}">{{ $label }}</label>
                <select id="{{ $field }}" name="{{ $field }}[]" multiple size="6" class="form-control" aria-describedby="{{ $field }}-help">
                    @foreach($contentLinkOptions[$optionsKey] as $id => $title)
                        <option value="{{ $id }}" @selected(in_array((string) $id, $selectedIds, true))>{{ $title }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted" id="{{ $field }}-help">برای انتخاب چند مورد یا لغو انتخاب از Ctrl (در مک Cmd) استفاده کنید.</small>
                @foreach(array_merge($errors->get($field), collect($errors->get($field . '.*'))->flatten()->all()) as $error)
                    <div class="invalid-feedback d-block">{{ $error }}</div>
                @endforeach
            </div>
        @endforeach
    </details>
@endif
