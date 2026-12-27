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
        $formUid = (string)($service->id ?? uniqid('svc_'));

        // در معماری جدید، همه چیز روی خود مدل Service است
        $fa = (object)[
            'title'       => $service->title_fa ?? null,
            'slug'        => $service->slug_fa ?? null,
            'description' => $service->description_fa ?? null,
            'meta_title'  => $service->seo?->meta_title_fa ?? null,
            'meta_desc'   => $service->seo?->meta_description_fa ?? null,
            'meta_keywords'   => $service->seo?->meta_keywords_fa ?? null,
        ];

        $en = (object)[
            'title'       => $service->title_en ?? null,
            'slug'        => $service->slug_en ?? null,
            'description' => $service->description_en ?? null,
            'meta_title'  => $service->seo?->meta_title_en ?? null,
            'meta_desc'   => $service->seo?->meta_description_en ?? null,
            'meta_keywords'   => $service->seo?->meta_keywords_en ?? null,
        ];
    @endphp

    <div class="pd-20 card-box mb-30">

        <h4 class="text-center mb-4">ویرایش سرویس</h4>

        @include('service::admin.components.errors')

        <div class="pd-20 card-box mb-30">

            {{-- فرم سرویس --}}
            @include('service::admin.services.partials._form', [
                'actionRoute' => route('admin.services.update', $service),
                'method' => 'PUT',
                'service' => $service,
                'fa' => $fa,
                'en' => $en,
                'formUid' => $formUid,
            ])

        </div>
    </div>

@endsection


@push('js')

    <script src="{{asset('/vendors/bootstrap-tagsinput/bootstrap-tagsinput.js')}}"></script>
    @if(config('service.presentation.host_assets', false))
    @vite(['resources/js/editors/service-editorjs.js', 'resources/css/editorjs-article.css'])
@endif
    <script src="{{ asset('/assets/js/service-edit.js') }}?v=3"></script>

@endpush

