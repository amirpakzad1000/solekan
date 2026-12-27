@extends(config('service.presentation.admin_layout', 'service::layouts.standalone'))

@push('style')
    <link rel="stylesheet" href="{{asset('/vendors/bootstrap-tagsinput/bootstrap-tagsinput.css')}}">
    @include('service::admin.services.partials.styles')
@endpush


@section('breadcrumb')
    @include('service::admin.services.partials._breadcrumb')
@endsection


@section('content')

    @php
        $service = $service ?? new \Studiobarg\Service\Infrastructure\Models\ServiceModel;
        $formUid = uniqid('svc_');
    @endphp

    <div class="pd-20 card-box mb-30">

        <h4 class="text-center mb-4">ایجاد سرویس جدید</h4>

        @include('service::admin.components.errors')

        @include('service::admin.services.partials._form', [
            'actionRoute' => route('admin.services.store'),
            'method' => 'POST',
            'service' => $service
        ])

    </div>

@endsection


@push('js')
    <script src="{{asset('/vendors/bootstrap-tagsinput/bootstrap-tagsinput.js')}}"></script>
    @if(config('service.presentation.host_assets', false))
    @vite(['resources/js/editors/service-editorjs.js', 'resources/css/editorjs-article.css'])
@endif
    <script src="{{ asset('assets/js/service-edit.js') }}?v=3"></script>
@endpush
