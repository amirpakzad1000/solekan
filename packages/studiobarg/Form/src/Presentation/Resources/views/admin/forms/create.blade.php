@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))


@section('title', __('form::admin.create_form'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('form::admin.create_form') }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.forms.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">{{ __('form::admin.form_name') }} <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           id="name"
                                           name="name"
                                           value="{{ old('name') }}"
                                           required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="slug" class="form-label">{{ __('form::admin.form_slug') }}</label>
                                    <input type="text"
                                           class="form-control @error('slug') is-invalid @enderror"
                                           id="slug"
                                           name="slug"
                                           value="{{ old('slug') }}">
                                    <div class="form-text">{{ __('form::admin.slug_help_text') }}</div>
                                    @error('slug')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="is_active"
                                       name="is_active"
                                       value="1"
                                       {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    {{ __('form::admin.is_active') }}
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="settings" class="form-label">{{ __('form::admin.form_settings') }}</label>
                            <textarea class="form-control @error('settings') is-invalid @enderror"
                                      id="settings"
                                      name="settings"
                                      rows="4"
                                      placeholder='{"send_notification": true, "success_message": "Thank you for your submission!"}'>{{ old('settings') }}</textarea>
                            <div class="form-text">{{ __('form::admin.settings_help_text') }}</div>
                            @error('settings')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr class="my-4">
                        <h5 class="mb-3">ترجمه انگلیسی (اختیاری)</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name_en" class="form-label">{{ __('form::admin.form_name') }} (EN)</label>
                                    <input type="text"
                                           class="form-control @error('name_en') is-invalid @enderror"
                                           id="name_en"
                                           name="name_en"
                                           value="{{ old('name_en') }}">
                                    @error('name_en')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="settings_en" class="form-label">{{ __('form::admin.form_settings') }} (EN)</label>
                            <textarea class="form-control @error('settings_en') is-invalid @enderror"
                                      id="settings_en"
                                      name="settings_en"
                                      rows="3"
                                      placeholder='{"success_message": "Thank you!"}'>{{ old('settings_en') }}</textarea>
                            @error('settings_en')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.forms.index') }}" class="btn btn-secondary">
                                {{ __('form::admin.cancel') }}
                            </a>
                            <button type="submit" class="btn btn-primary">
                                {{ __('form::admin.save') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');

    nameInput.addEventListener('input', function() {
        if (!slugInput.value) {
            slugInput.value = this.value
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .trim('-');
        }
    });
});
</script>
@endpush
@endsection

