@props(['form' => null, 'viewModel' => null, 'action' => null, 'method' => 'POST', 'class' => '', 'submissionContext' => [], 'variant' => ''])

@php
    /** @var \Studiobarg\Form\Presentation\ViewModels\FormStructureViewModel $vm */
    $vm = $viewModel ?? ($form instanceof \Studiobarg\Form\Presentation\ViewModels\FormStructureViewModel ? $form : new \Studiobarg\Form\Presentation\ViewModels\FormStructureViewModel($form, app()->getLocale(), $action, $method));
@endphp

<div class="form-container {{ $class }}">
    <form method="POST"
          action="{{ $vm->action() }}"
          @if($vm->hasFiles()) enctype="{{ $vm->enctype() }}" @endif
          class="{{ isset($attributes) ? $attributes->get('class') : '' }}"
          data-dynamic-form="1"
          data-required-message="{{ app()->getLocale() === 'fa' ? 'حداقل یک گزینه را انتخاب کنید.' : 'Select at least one option.' }}">
        @csrf

        {{-- References supplied by the embedding controller; revalidated on submission. --}}
        @foreach($submissionContext as $contextKey => $contextValue)
            @if(is_string($contextKey) && preg_match('/^[a-z][a-z0-9_]*$/D', $contextKey) && is_scalar($contextValue))
                <input type="hidden" name="_submission_context[{{ $contextKey }}]" value="{{ $contextValue }}">
            @endif
        @endforeach

        @if(config('form.honeypot.enabled', config('form.spam_protection.enabled', true)))
            @php
                $honeypotField = (string) config('form.honeypot.field', config('form.spam_protection.honeypot_field', 'website_url'));
            @endphp
            @if($honeypotField !== '')
                <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
                    <label for="hp_{{ $honeypotField }}">{{ $honeypotField }}</label>
                    <input type="text"
                           id="hp_{{ $honeypotField }}"
                           name="{{ $honeypotField }}"
                           value=""
                           tabindex="-1"
                           autocomplete="off">
                </div>
            @endif
        @endif

        <div class="row">
            @foreach($vm->fields() as $field)
                <div class="form-field mb-4 {{ $field->columnClass() }}"
                     data-form-field-wrapper
                     data-field-name="{{ $field->name() }}"
                     data-field-type="{{ $field->type() }}"
                     data-field-required="{{ $field->isRequired() ? '1' : '0' }}"
                     @if($field->isHidden()) hidden @endif
                     data-conditions="{{ $field->conditionsJson() }}">
                    @include('form::components.field', [
                        'field' => $field,
                    ])
                </div>
            @endforeach
        </div>

        {{-- Submit Button --}}
        <div class="form-actions mt-4">
            @if($variant === 'creovibe-contact')
                <div class="theme-btn-main d-flex flex-wrap gap-2">
                    <button type="submit" class="theme-btn-six">
                        <span class="btn-title">{{ $vm->submitButtonLabel() }}</span>
                    </button>
                </div>
            @else
                <button type="submit" class="theme-btn header-btn1">
                    {{ $vm->submitButtonLabel() }}
                </button>
            @endif
        </div>
    </form>
</div>

{{-- One small, framework-independent script per page, independent of the theme. --}}
@once
    @push('scripts')
        <script type="module" src="{{ asset(trim(config('form.assets_path', 'vendor/form'), '/') . '/js/dynamic-form.js') }}"></script>
    @endpush
@endonce
