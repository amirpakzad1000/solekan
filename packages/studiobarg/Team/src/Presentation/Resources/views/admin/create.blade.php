@extends(config('team.presentation.admin_layout', 'team::layouts.standalone'))

@section('title', __('team::team.admin.create_title'))

@section('content')
    <div class="pd-20 card-box mb-30">
        <h4 class="text-blue h4 mb-20">{{ __('team::team.admin.create_title') }}</h4>
        <form action="{{ route('admin.team.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('team::admin.partials._form')
        </form>
    </div>
@endsection
