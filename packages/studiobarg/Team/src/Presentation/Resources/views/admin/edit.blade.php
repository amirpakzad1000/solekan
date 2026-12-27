@extends(config('team.presentation.admin_layout', 'team::layouts.standalone'))

@section('title', __('team::team.admin.edit_title'))

@section('content')
    <div class="pd-20 card-box mb-30">
        <h4 class="text-blue h4 mb-20">{{ __('team::team.admin.edit_title') }}</h4>
        <form action="{{ route('admin.team.update', $member->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('team::admin.partials._form')
        </form>
    </div>
@endsection
