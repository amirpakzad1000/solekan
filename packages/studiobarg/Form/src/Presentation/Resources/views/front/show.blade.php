@extends(config('form.front_layout') ?? (config('form.host_layouts', false) && view()->exists('Front::layout.master') ? 'Front::layout.master' : 'form::layouts.front'))

@section('title', $form->getNameForLocale(app()->getLocale() ?? 'fa'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            {{-- Success Message --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- Error Messages --}}
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <h5>{{ __('form::form.form_errors') }}</h5>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- Form Component --}}
            @include('form::components.form', ['form' => $form])
        </div>
    </div>
</div>
@endsection

