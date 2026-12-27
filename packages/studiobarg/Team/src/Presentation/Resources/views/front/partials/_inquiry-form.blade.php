@if(session('team_inquiry_success'))
    <div class="alert alert-success mb-3" role="status">{{ session('team_inquiry_success') }}</div>
@endif

@if(session('team_inquiry_error'))
    <div class="alert alert-danger mb-3" role="alert">{{ session('team_inquiry_error') }}</div>
@endif

@if($errors->hasAny(['name', 'email', 'website', 'message']))
    <div class="alert alert-danger mb-3" role="alert">{{ __('team::team.details.inquiry_validation') }}</div>
@endif

{{-- Keep the native Laravel POST/redirect workflow, not the template's sendmail AJAX handler. --}}
<form id="team-inquiry-form" action="{{ route('team.inquiry.submit', ['locale' => $locale, 'slug' => $member->slug]) }}" method="POST">
    @csrf
    <div class="row">
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="team-inquiry-name" class="visually-hidden">{{ __('team::team.details.name_placeholder') }}</label>
                <input id="team-inquiry-name" name="name" class="form-control @error('name') is-invalid @enderror" type="text"
                    value="{{ old('name') }}" placeholder="{{ __('team::team.details.name_placeholder') }}" autocomplete="name"
                    required minlength="2" maxlength="150" @error('name') aria-invalid="true" aria-describedby="team-inquiry-name-error" @enderror>
                @error('name')<div class="invalid-feedback" id="team-inquiry-name-error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="team-inquiry-email" class="visually-hidden">{{ __('team::team.details.email_placeholder') }}</label>
                <input id="team-inquiry-email" name="email" class="form-control @error('email') is-invalid @enderror" type="email"
                    value="{{ old('email') }}" placeholder="{{ __('team::team.details.email_placeholder') }}" autocomplete="email"
                    required maxlength="191" dir="auto" @error('email') aria-invalid="true" aria-describedby="team-inquiry-email-error" @enderror>
                @error('email')<div class="invalid-feedback" id="team-inquiry-email-error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="col-12">
            <div class="mb-3">
                <label for="team-inquiry-website" class="visually-hidden">{{ __('team::team.details.website_placeholder') }}</label>
                <input id="team-inquiry-website" name="website" class="form-control @error('website') is-invalid @enderror" type="text"
                    value="{{ old('website') }}" placeholder="{{ __('team::team.details.website_placeholder') }}" autocomplete="url"
                    inputmode="url" maxlength="255" dir="auto" @error('website') aria-invalid="true" aria-describedby="team-inquiry-website-error" @enderror>
                @error('website')<div class="invalid-feedback" id="team-inquiry-website-error">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
    <div class="mb-3">
        <label for="team-inquiry-message" class="visually-hidden">{{ __('team::team.details.message_placeholder') }}</label>
        <textarea id="team-inquiry-message" name="message" class="form-control @error('message') is-invalid @enderror" rows="5"
            placeholder="{{ __('team::team.details.message_placeholder') }}" required minlength="5" maxlength="3000"
            @error('message') aria-invalid="true" aria-describedby="team-inquiry-message-error" @enderror>{{ old('message') }}</textarea>
        @error('message')<div class="invalid-feedback" id="team-inquiry-message-error">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 theme-btn-main text-center">
        <button type="submit" class="theme-btn-six justify-content-center">
            <span class="btn-title">{{ __('team::team.details.send_button') }}</span>
        </button>
    </div>
</form>
