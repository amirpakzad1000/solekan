@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))

@section('title', __('form::admin.edit_form'))
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @if(\Illuminate\Support\Facades\Route::has('dashboard'))
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">پیشخوان</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.forms.index') }}">{{ __('form::admin.forms') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            {{ __('form::admin.edit_form') }}
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection
@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header" style="text-align: center">
                    <h3 class="card-title">{{ __('form::admin.edit_form') }}: {{ $form->name }}</h3>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <form action="{{ route('admin.forms.update', $form) }}" method="POST" class="formSite">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">{{ __('form::admin.form_name') }} <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           id="name"
                                           name="name"
                                           value="{{ $errors->has('name') ? old('name') : $form->name }}"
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
                                           value="{{ $errors->has('slug') ? old('slug') : $form->slug }}">
                                    <div class="form-text">{{ __('form::admin.slug_help_text') }}</div>
                                    @error('slug')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <label class="form-check-label" for="is_active">
                                    {{ __('form::admin.is_active') }}
                                </label>
                                <input class="form-check-input ml-2"
                                       type="checkbox"
                                       id="is_active"
                                       name="is_active"
                                       value="1"
                                       {{ ($errors->has('is_active') ? old('is_active') : $form->is_active) ? 'checked' : '' }}>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="settings" class="form-label">{{ __('form::admin.form_settings') }}</label>
                            <textarea class="form-control @error('settings') is-invalid @enderror"
                                      id="settings"
                                      name="settings"
                                      rows="4"
                                      placeholder='{"send_notification": true, "success_message": "Thank you for your submission!"}'>{{ $errors->has('settings') ? old('settings') : json_encode($form->settings, JSON_PRETTY_PRINT) }}</textarea>
                            <div class="form-text">{{ __('form::admin.settings_help_text') }}</div>
                            @error('settings')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @php
                            $formEn = $form->relationLoaded('translations') ? $form->translations->where('locale', 'en')->first() : $form->translations()->where('locale', 'en')->first();
                        @endphp
                        <hr class="my-4">
                        <h5 class="mb-3">{{ __('form::admin.translation_en') }}</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name_en" class="form-label">{{ __('form::admin.form_name') }} (EN)</label>
                                    <input type="text"
                                           class="form-control @error('name_en') is-invalid @enderror"
                                           id="name_en"
                                           name="name_en"
                                           value="{{ $errors->has('name_en') ? old('name_en') : (optional($formEn)->name ?? old('name_en')) }}">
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
                                      placeholder='{"success_message": "Thank you!"}'>{{ $errors->has('settings_en') ? old('settings_en') : ($formEn ? json_encode($formEn->settings ?? [], JSON_PRETTY_PRINT) : old('settings_en')) }}</textarea>
                            @error('settings_en')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end">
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

            <!-- Form Fields Section -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('form::admin.fields') }}</h3>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addFieldModal">
                        <i class="fas fa-plus"></i> {{ __('form::admin.add_field') }}
                    </button>
                </div>
                <div class="card-body">
                    @if($form->fields->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('form::admin.field_name') }}</th>
                                        <th>{{ __('form::admin.field_type') }}</th>
                                        <th>{{ __('form::admin.field_label') }}</th>
                                        <th>{{ __('form::admin.is_required') }}</th>
                                        <th>{{ __('form::admin.field_order') }}</th>
                                        <th>{{ __('form::admin.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($form->fields as $field)
                                        @php $fieldEn = $field->translations->where('locale', 'en')->first(); @endphp
                                        <tr>
                                            <td><code>{{ $field->name }}</code></td>
                                            <td>{{ $field->type }}</td>
                                            <td>{{ $field->label }}</td>
                                            <td>
                                                @if($field->is_required)
                                                    <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('form::admin.no') }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $field->order }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary btn-custom-r"
                                                            data-toggle="modal"
                                                            data-target="#editFieldModal"
                                                            data-field-id="{{ $field->id }}"
                                                            data-field-name="{{ $field->name }}"
                                                            data-field-type="{{ $field->type }}"
                                                            data-field-label="{{ $field->label }}"
                                                            data-field-required="{{ $field->is_required ? '1' : '0' }}"
                                                            data-field-active="{{ $field->is_active ? '1' : '0' }}"
                                                            data-field-order="{{ $field->order }}"
                                                            data-field-options="{{ json_encode($field->options) }}"
                                                            data-field-placeholder="{{ $field->placeholder }}"
                                                            data-field-help="{{ $field->help_text }}"
                                                            data-field-conditions="{{ json_encode($field->conditions ?? (object)[]) }}"
                                                            data-field-label-en="{{ optional($fieldEn)->label }}"
                                                            data-field-placeholder-en="{{ optional($fieldEn)->placeholder }}"
                                                            data-field-help-en="{{ optional($fieldEn)->help_text }}"
                                                            data-field-options-en="{{ $fieldEn && $fieldEn->options ? json_encode($fieldEn->options) : '' }}"
                                                            title="{{ __('form::admin.edit') }}">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <form action="{{ route('admin.forms.fields.destroy', [$form, $field]) }}"
                                                          method="POST"
                                                          class="d-inline"
                                                          onsubmit="return confirm('{{ __('form::admin.confirm_delete_field') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="btn btn-sm btn-outline-danger btn-custom-l"
                                                                title="{{ __('form::admin.delete') }}">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted">{{ __('form::admin.no_fields_found') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Field Modal -->
<div class="modal fade" id="addFieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="addFieldForm" action="{{ route('admin.forms.fields.store', $form) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('form::admin.add_field') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_name" class="form-label">{{ __('form::admin.field_name') }} <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('field_name') is-invalid @enderror"
                                       id="field_name"
                                       name="field_name"
                                       value="{{ old('field_name') }}"
                                       required>
                                @error('field_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_type" class="form-label">{{ __('form::admin.field_type') }} <span class="text-danger">*</span></label>
                                <select class="form-control @error('field_type') is-invalid @enderror"
                                        id="field_type"
                                        name="field_type"
                                        required>
                                    <option value="">{{ __('form::form.select_option') }}</option>
                                    @foreach(config('form.field_types', []) as $type => $label)
                                        <option value="{{ $type }}" {{ old('field_type') == $type ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('field_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="field_label" class="form-label">{{ __('form::admin.field_label') }} <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('field_label') is-invalid @enderror"
                               id="field_label"
                               name="field_label"
                               value="{{ old('field_label') }}"
                               required>
                        @error('field_label')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="field_placeholder" class="form-label">{{ __('form::admin.field_placeholder') }}</label>
                        <input type="text"
                               class="form-control @error('field_placeholder') is-invalid @enderror"
                               id="field_placeholder"
                               name="field_placeholder"
                               value="{{ old('field_placeholder') }}">
                        @error('field_placeholder')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="field_help_text" class="form-label">{{ __('form::admin.field_help_text') }}</label>
                        <textarea class="form-control @error('field_help_text') is-invalid @enderror"
                                  id="field_help_text"
                                  name="field_help_text"
                                  rows="2">{{ old('field_help_text') }}</textarea>
                        @error('field_help_text')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                                <label for="field_options" class="form-label">{{ __('form::admin.options') }} (JSON)</label>
                                <textarea class="form-control mb-2" id="field_options" name="field_options" rows="2" placeholder='{"support":"Support","sales":"Sales"}'>{{ old('field_options') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="field_conditions" class="form-label">Conditions (JSON)</label>
                        <textarea class="form-control @error('field_conditions') is-invalid @enderror"
                                  id="field_conditions"
                                  name="field_conditions"
                                  rows="4"
                                  placeholder='{"visible_when": {"all": [{"field":"request_type","op":"=","value":"buy"}]}}'>{{ old('field_conditions') }}</textarea>
                        <div class="form-text small">Example: {"visible_when": {"all": [{"field":"request_type","op":"=","value":"buy"}]}, "required_when": {"all": [...]}}</div>
                        @error('field_conditions')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <p class="mb-2 small text-muted">{{ __('form::admin.translation_en') }}</p>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_label_en" class="form-label">{{ __('form::admin.field_label') }} (EN)</label>
                                <input type="text" class="form-control" id="field_label_en" name="field_label_en" value="{{ old('field_label_en') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_placeholder_en" class="form-label">{{ __('form::admin.field_placeholder') }} (EN)</label>
                                <input type="text" class="form-control" id="field_placeholder_en" name="field_placeholder_en" value="{{ old('field_placeholder_en') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_help_text_en" class="form-label">{{ __('form::admin.field_help_text') }} (EN)</label>
                                <textarea class="form-control" id="field_help_text_en" name="field_help_text_en" rows="2">{{ old('field_help_text_en') }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_options_en" class="form-label">Options (EN) JSON</label>
                                <textarea class="form-control" id="field_options_en" name="field_options_en" rows="2" placeholder='["Option A", "Option B"]'>{{ old('field_options_en') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="field_order" class="form-label">{{ __('form::admin.field_order') }}</label>
                                <input type="number"
                                       class="form-control @error('field_order') is-invalid @enderror"
                                       id="field_order"
                                       name="field_order"
                                       value="{{ old('field_order', $form->fields->max('order') + 1) }}"
                                       min="0">
                                @error('field_order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           id="field_required"
                                           name="field_is_required"
                                           value="1"
                                           {{ old('field_is_required') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="field_required">
                                        {{ __('form::admin.is_required') }}
                                    </label>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           id="field_active"
                                           name="field_is_active"
                                           value="1"
                                           {{ old('field_is_active', true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="field_active">
                                        {{ __('form::admin.is_active') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('form::admin.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('form::admin.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Field Modal -->
<div class="modal fade" id="editFieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editFieldForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('form::admin.edit_field') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_name" class="form-label">{{ __('form::admin.field_name') }} <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="edit_field_name"
                                       name="name"
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_type" class="form-label">{{ __('form::admin.field_type') }} <span class="text-danger">*</span></label>
                                <select class="form-control @error('type') is-invalid @enderror"
                                        id="edit_field_type"
                                        name="type"
                                        required>
                                    <option value="">{{ __('form::form.select_option') }}</option>
                                    @foreach(config('form.field_types', []) as $type => $label)
                                        <option value="{{ $type }}">
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_field_label" class="form-label">{{ __('form::admin.field_label') }} <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control @error('label') is-invalid @enderror"
                               id="edit_field_label"
                               name="label"
                               required>
                        @error('label')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="edit_field_placeholder" class="form-label">{{ __('form::admin.field_placeholder') }}</label>
                        <input type="text"
                               class="form-control @error('placeholder') is-invalid @enderror"
                               id="edit_field_placeholder"
                               name="placeholder">
                        @error('placeholder')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="edit_field_help_text" class="form-label">{{ __('form::admin.field_help_text') }}</label>
                        <textarea class="form-control @error('help_text') is-invalid @enderror"
                                  id="edit_field_help_text"
                                  name="help_text"
                                  rows="2"></textarea>
                        @error('help_text')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                                <label for="edit_field_options" class="form-label">{{ __('form::admin.options') }} (JSON)</label>
                                <textarea class="form-control mb-2" id="edit_field_options" name="options" rows="2" placeholder='{"support":"Support","sales":"Sales"}'></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="edit_field_conditions" class="form-label">Conditions (JSON)</label>
                        <textarea class="form-control @error('conditions') is-invalid @enderror"
                                  id="edit_field_conditions"
                                  name="conditions"
                                  rows="4"
                                  placeholder='{"visible_when": {"all": [{"field":"request_type","op":"=","value":"buy"}]}}'></textarea>
                        <div class="form-text small">Example: {"visible_when": {"all": [{"field":"request_type","op":"=","value":"buy"}]}, "required_when": {"all": [...]}}</div>
                        @error('conditions')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <p class="mb-2 small text-muted">{{ __('form::admin.translation_en') }}</p>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_label_en" class="form-label">{{ __('form::admin.field_label') }} (EN)</label>
                                <input type="text" class="form-control" id="edit_field_label_en" name="label_en">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_placeholder_en" class="form-label">{{ __('form::admin.field_placeholder') }} (EN)</label>
                                <input type="text" class="form-control" id="edit_field_placeholder_en" name="placeholder_en">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_help_text_en" class="form-label">{{ __('form::admin.field_help_text') }} (EN)</label>
                                <textarea class="form-control" id="edit_field_help_text_en" name="help_text_en" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_options_en" class="form-label">Options (EN) JSON</label>
                                <textarea class="form-control" id="edit_field_options_en" name="options_en" rows="2" placeholder='["Option A", "Option B"]'></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_field_order" class="form-label">{{ __('form::admin.field_order') }}</label>
                                <input type="number"
                                       class="form-control @error('order') is-invalid @enderror"
                                       id="edit_field_order"
                                       name="order"
                                       min="0">
                                @error('order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           id="edit_field_required"
                                           name="is_required"
                                           value="1">
                                    <label class="form-check-label" for="edit_field_required">
                                        {{ __('form::admin.is_required') }}
                                    </label>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           id="edit_field_active"
                                           name="is_active"
                                           value="1">
                                    <label class="form-check-label" for="edit_field_active">
                                        {{ __('form::admin.is_active') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('form::admin.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('form::admin.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-generate slug from name
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');

    if (nameInput && slugInput) {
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
    }

    // Field editing functionality
    const editFieldModal = $('#editFieldModal');
    let currentFieldId = null;

    // Handle edit field button clicks
    $(document).on('click', 'button[data-target="#editFieldModal"]', function(e) {
        e.preventDefault();

        const button = $(this);
        currentFieldId = button.data('field-id');

        if (!currentFieldId) {
            console.error('Field ID not found');
            return;
        }

        // Get field data from data attributes
        const rawConditions = button.data('field-conditions');
        const conditionsStr = (typeof rawConditions === 'string')
            ? rawConditions
            : (rawConditions ? JSON.stringify(rawConditions, null, 2) : '');
        const fieldData = {
            id: button.data('field-id'),
            name: button.data('field-name'),
            type: button.data('field-type'),
            label: button.data('field-label'),
            placeholder: button.data('field-placeholder'),
            help_text: button.data('field-help'),
            conditions: conditionsStr,
            order: button.data('field-order'),
            is_required: button.data('field-required') == 1 || button.data('field-required') == true,
            is_active: button.data('field-active') == 1 || button.data('field-active') == true,
            label_en: button.data('field-label-en') || '',
            placeholder_en: button.data('field-placeholder-en') || '',
            help_text_en: button.data('field-help-en') || '',
            options: button.data('field-options') || '',
            options_en: button.data('field-options-en') || ''
        };

        console.log('Button clicked:', button);
        console.log('Raw data attributes:');
        console.log('- field-id:', button.data('field-id'));
        console.log('- field-name:', button.data('field-name'));
        console.log('- field-type:', button.data('field-type'));
        console.log('- field-label:', button.data('field-label'));
        console.log('Field data from attributes:', fieldData);

        // Populate modal with field data immediately
        populateModalImmediate(fieldData);
    });


    // Function to populate modal with field data immediately
    function populateModalImmediate(fieldData) {
        console.log('Populating modal with data:', fieldData);

        // Populate form fields immediately
        editFieldModal.find('#edit_field_name').val(fieldData.name || '');
        editFieldModal.find('#edit_field_type').val(fieldData.type || '');
        editFieldModal.find('#edit_field_label').val(fieldData.label || '');
        editFieldModal.find('#edit_field_placeholder').val(fieldData.placeholder || '');
        editFieldModal.find('#edit_field_help_text').val(fieldData.help_text || '');
        editFieldModal.find('#edit_field_conditions').val(fieldData.conditions || '');
        editFieldModal.find('#edit_field_order').val(fieldData.order || '');
        editFieldModal.find('#edit_field_label_en').val(fieldData.label_en || '');
        editFieldModal.find('#edit_field_placeholder_en').val(fieldData.placeholder_en || '');
        editFieldModal.find('#edit_field_help_text_en').val(fieldData.help_text_en || '');
        editFieldModal.find('#edit_field_options').val(typeof fieldData.options === 'string' ? fieldData.options : (fieldData.options ? JSON.stringify(fieldData.options) : ''));
        editFieldModal.find('#edit_field_options_en').val(typeof fieldData.options_en === 'string' ? fieldData.options_en : (fieldData.options_en ? JSON.stringify(fieldData.options_en) : ''));

        // Handle checkboxes
        editFieldModal.find('#edit_field_required').prop('checked', fieldData.is_required || false);
        editFieldModal.find('#edit_field_active').prop('checked', fieldData.is_active !== false);

        // Update form action URL
        const actionUrl = `{{ url('admin/forms/' . $form->getRouteKey() . '/fields') }}/${fieldData.id}`;
        editFieldModal.find('#editFieldForm').attr('action', actionUrl);
        console.log('Form action URL set to:', actionUrl);

        console.log('Fields populated successfully');
        console.log('Name field value:', editFieldModal.find('#edit_field_name').val());
        console.log('Type field value:', editFieldModal.find('#edit_field_type').val());
        console.log('Label field value:', editFieldModal.find('#edit_field_label').val());

        // Show the modal after populating
        editFieldModal.modal('show');
    }

    // Function to populate modal with field data (legacy)
    function populateModal(fieldData) {
        console.log('Populating modal with data:', fieldData);

        // Show the modal first
        editFieldModal.modal('show');

        // Use setTimeout to ensure modal is fully rendered
        setTimeout(function() {
            console.log('Modal shown, populating fields...');

            // Populate form fields
            editFieldModal.find('#edit_field_name').val(fieldData.name || '');
            editFieldModal.find('#edit_field_type').val(fieldData.type || '');
            editFieldModal.find('#edit_field_label').val(fieldData.label || '');
            editFieldModal.find('#edit_field_placeholder').val(fieldData.placeholder || '');
            editFieldModal.find('#edit_field_help_text').val(fieldData.help_text || '');
            editFieldModal.find('#edit_field_conditions').val(fieldData.conditions || '');
            editFieldModal.find('#edit_field_order').val(fieldData.order || '');
            editFieldModal.find('#edit_field_label_en').val(fieldData.label_en || '');
            editFieldModal.find('#edit_field_placeholder_en').val(fieldData.placeholder_en || '');
            editFieldModal.find('#edit_field_help_text_en').val(fieldData.help_text_en || '');
            editFieldModal.find('#edit_field_options').val(typeof fieldData.options === 'string' ? fieldData.options : (fieldData.options ? JSON.stringify(fieldData.options) : ''));
        editFieldModal.find('#edit_field_options_en').val(typeof fieldData.options_en === 'string' ? fieldData.options_en : (fieldData.options_en ? JSON.stringify(fieldData.options_en) : ''));

            // Handle checkboxes
            editFieldModal.find('#edit_field_required').prop('checked', fieldData.is_required || false);
            editFieldModal.find('#edit_field_active').prop('checked', fieldData.is_active !== false);

            // Update form action URL
            const actionUrl = `{{ url('admin/forms/' . $form->getRouteKey() . '/fields') }}/${fieldData.id}`;
            editFieldModal.find('#editFieldForm').attr('action', actionUrl);
            console.log('Form action URL set to:', actionUrl);

            console.log('Fields populated successfully');
            console.log('Name field value:', editFieldModal.find('#edit_field_name').val());
            console.log('Type field value:', editFieldModal.find('#edit_field_type').val());
            console.log('Label field value:', editFieldModal.find('#edit_field_label').val());
        }, 300);
    }

    const addFieldModal = $('#addFieldModal');

    function submitFieldModalForm(formElement, modalElement) {
        const form = $(formElement);
        const formData = new FormData(formElement);
        const url = form.attr('action');
        const csrfToken = $('meta[name="csrf-token"]').attr('content')
            || form.find('input[name="_token"]').val()
            || '';

        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.prop('disabled', true).text('{{ __('form::admin.saving') !== 'form::admin.saving' ? __('form::admin.saving') : 'Saving...' }}');

        $.ajax({
            url: url,
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            data: formData,
            processData: false,
            contentType: false,
            success: function() {
                modalElement.modal('hide');
                location.reload();
            },
            error: function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showModalValidationErrors(modalElement, xhr.responseJSON.errors);
                } else {
                    const message = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Failed to save field. Please try again.';
                    alert(message);
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    }

    $(document).on('submit', '#addFieldForm', function(e) {
        e.preventDefault();
        submitFieldModalForm(this, addFieldModal);
    });

    $(document).on('submit', '#editFieldForm', function(e) {
        e.preventDefault();
        submitFieldModalForm(this, editFieldModal);
    });

    // Function to show validation errors safely inside target modal
    function showModalValidationErrors(modalElement, errors) {
        modalElement.find('.is-invalid').removeClass('is-invalid');
        modalElement.find('.invalid-feedback').remove();

        // Show new errors safely using .text() to prevent DOM XSS
        Object.keys(errors).forEach(function(field) {
            const input = modalElement.find(`[name="${field}"]`);
            if (input.length) {
                input.addClass('is-invalid');
                $('<div class="invalid-feedback"></div>')
                    .text(String(errors[field][0] ?? ''))
                    .insertAfter(input);
            }
        });
    }

});
</script>
@endpush
@endsection

