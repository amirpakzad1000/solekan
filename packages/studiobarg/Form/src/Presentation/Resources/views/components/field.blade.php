@props(['field'])

@php
    /** @var \Studiobarg\Form\Presentation\ViewModels\FormFieldViewModel $field */
    $field = $field instanceof \Studiobarg\Form\Presentation\ViewModels\FormFieldViewModel
        ? $field
        : new \Studiobarg\Form\Presentation\ViewModels\FormFieldViewModel($field, app()->getLocale());

    $fieldName = $field->name();
    $fieldId = $field->id();
    $fieldType = $field->type();
    $fieldValue = $field->value();
    $options = $field->options();
@endphp

<div class="form-group">
    @if(!$field->isHidden())
        <label for="{{ $fieldId }}" class="form-label">
            {{ $field->label() }}
            <span class="text-danger required" data-form-required-marker @unless($field->isRequired()) hidden @endunless aria-hidden="true">*</span>
        </label>
    @endif

    @switch($fieldType)
        {{-- Standard Inputs --}}
        @case('text')
        @case('email')
        @case('tel')
        @case('mobile')
        @case('url')
        @case('number')
        @case('date')
        @case('time')
        @case('datetime-local')
        @case('password')
            <div class="custom-form">
                <div class="form-clt">
                    <input type="{{ $fieldType === 'mobile' ? 'tel' : $fieldType }}"
                           id="{{ $fieldId }}"
                           name="{{ $fieldName }}"
                           value="{{ $fieldValue }}"
                           placeholder="{{ $field->placeholder() }}"
                           class="form-control @error($fieldName) is-invalid @enderror"
                           {{ $field->isRequired() ? 'required' : '' }}>
                </div>
            </div>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- Textarea --}}
        @case('textarea')
            <div class="form-clt">
                <textarea id="{{ $fieldId }}"
                          name="{{ $fieldName }}"
                          placeholder="{{ $field->placeholder() }}"
                          class="form-control @error($fieldName) is-invalid @enderror"
                          rows="4"
                          {{ $field->isRequired() ? 'required' : '' }}>{{ $fieldValue }}</textarea>
            </div>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- Select Dropdown --}}
        @case('select')
            <select id="{{ $fieldId }}"
                    name="{{ $fieldName }}"
                    class="form-control @error($fieldName) is-invalid @enderror"
                    {{ $field->isRequired() ? 'required' : '' }}>
                <option value="">{{ __('form::form.select_option') }}</option>
                @foreach($options as $optValue => $optLabel)
                    <option value="{{ $optValue }}" {{ (string) $fieldValue === (string) $optValue ? 'selected' : '' }}>
                        {{ $optLabel }}
                    </option>
                @endforeach
            </select>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- Radio Group --}}
        @case('radio')
            <div class="radio-group">
                @foreach($options as $optValue => $optLabel)
                    <div class="form-check radio-item">
                        <input class="form-check-input"
                               type="radio"
                               id="{{ $fieldId }}_{{ $loop->index }}"
                               name="{{ $fieldName }}"
                               value="{{ $optValue }}"
                               {{ (string) $fieldValue === (string) $optValue ? 'checked' : '' }}
                               {{ $field->isRequired() ? 'required' : '' }}>
                        <label class="form-check-label" for="{{ $fieldId }}_{{ $loop->index }}">
                            {{ $optLabel }}
                        </label>
                    </div>
                @endforeach
            </div>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- Checkbox Group --}}
        @case('checkbox')
            @if(count($options) > 1)
                <div class="checkbox-group">
                    @foreach($options as $optValue => $optLabel)
                        <div class="form-check checkbox-item">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="{{ $fieldId }}_{{ $loop->index }}"
                                   name="{{ $fieldName }}[]"
                                   value="{{ $optValue }}"
                                   {{ is_array($fieldValue) && in_array((string)$optValue, array_map('strval', $fieldValue), true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $fieldId }}_{{ $loop->index }}">
                                {{ $optLabel }}
                            </label>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="form-check checkbox-item">
                    <input class="form-check-input"
                           type="checkbox"
                           id="{{ $fieldId }}"
                           name="{{ $fieldName }}"
                           value="1"
                           {{ $fieldValue ? 'checked' : '' }}
                           {{ $field->isRequired() ? 'required' : '' }}>
                    <label class="form-check-label" for="{{ $fieldId }}">
                        {{ $field->label() }}
                    </label>
                </div>
            @endif
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- File Upload --}}
        @case('file')
        @case('image')
            <input type="file"
                   id="{{ $fieldId }}"
                   name="{{ $fieldName }}"
                   class="form-control @error($fieldName) is-invalid @enderror"
                   accept="{{ $field->fileAccept() }}"
                   {{ $field->isRequired() ? 'required' : '' }}>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @break

        {{-- Hidden Input --}}
        @case('hidden')
            <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
            @break

        {{-- Default Fallback --}}
        @default
            <input type="text"
                   id="{{ $fieldId }}"
                   name="{{ $fieldName }}"
                   value="{{ $fieldValue }}"
                   placeholder="{{ $field->placeholder() }}"
                   class="form-control @error($fieldName) is-invalid @enderror"
                   {{ $field->isRequired() ? 'required' : '' }}>
            @error($fieldName)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
    @endswitch

    {{-- Help Text --}}
    @if($field->helpText() && !$field->isHidden())
        <small class="form-text text-muted help-text d-block mt-1">{{ $field->helpText() }}</small>
    @endif
</div>
