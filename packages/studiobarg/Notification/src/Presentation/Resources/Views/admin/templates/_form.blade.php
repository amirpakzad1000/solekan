@php
    $isEdit = isset($template) && $template !== null;
    $channelLabels = [
        'database' => 'Database',
        'email' => 'Email',
        'sms' => 'SMS',
    ];
@endphp

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @method($method)

    <div class="row">
        <div class="col-md-8">
            <div class="mb-3">
                <label for="code" class="form-label">کد قالب <span class="text-danger">*</span></label>
                <input type="text"
                       name="code"
                       id="code"
                       value="{{ old('code', $isEdit ? $template->getCode() : '') }}"
                       class="form-control @error('code') is-invalid @enderror"
                       placeholder="welcome_sms"
                       maxlength="100"
                       required>
                <div class="form-text">شناسه یکتا مثل <code>welcome_sms</code> یا <code>order_paid_email</code></div>
                @error('code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="channel" class="form-label">کانال <span class="text-danger">*</span></label>
                <select name="channel"
                        id="channel"
                        class="form-select @error('channel') is-invalid @enderror"
                        required>
                    <option value="">انتخاب کانال…</option>
                    @foreach($channels as $channel)
                        <option value="{{ $channel }}"
                            @selected(old('channel', $isEdit ? $template->getChannel()->getValue() : '') === $channel)>
                            {{ $channelLabels[$channel] ?? strtoupper($channel) }}
                        </option>
                    @endforeach
                </select>
                @error('channel')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="title_template" class="form-label">قالب عنوان</label>
                <input type="text"
                       name="title_template"
                       id="title_template"
                       value="{{ old('title_template', $isEdit ? $template->getTitleTemplate() : '') }}"
                       class="form-control @error('title_template') is-invalid @enderror"
                       maxlength="255"
                       placeholder="سلام @{{first_name}}">
                @error('title_template')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="body_template" class="form-label">قالب متن <span class="text-danger">*</span></label>
                <textarea name="body_template"
                          id="body_template"
                          rows="8"
                          class="form-control @error('body_template') is-invalid @enderror"
                          required
                          placeholder="Hello @{{first_name}}, your code is @{{code}}">{{ old('body_template', $isEdit ? $template->getBodyTemplate() : '') }}</textarea>
                <div class="form-text">
                    از متغیرها به صورت <code>@{{name}}</code> استفاده کنید؛ مثلاً
                    <code>@{{first_name}}</code> یا <code>@{{code}}</code>.
                </div>
                @error('body_template')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox"
                       name="is_active"
                       id="is_active"
                       value="1"
                       class="form-check-input @error('is_active') is-invalid @enderror"
                       @checked(old('is_active', $isEdit ? ($template->isActive() ? '1' : '0') : '1') == '1')>
                <label class="form-check-label" for="is_active">فعال</label>
                @error('is_active')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">راهنما</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">
                        هنگام ارسال اعلان با <code>template_code</code>، عنوان و متن از این قالب کامپایل می‌شوند.
                    </p>
                    <p class="text-muted small mb-0">
                        فقط قالب‌های <strong>فعال</strong> در ارسال قابل استفاده هستند.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12 d-flex justify-content-between">
            <a href="{{ route('admin.notifications.templates.index') }}" class="btn btn-secondary">
                بازگشت
            </a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'به‌روزرسانی' : 'ذخیره' }}
            </button>
        </div>
    </div>
</form>
