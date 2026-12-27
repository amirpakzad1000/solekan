@php($__galleryForDeleteForms = $service->getMedia('gallery'))

@if($__galleryForDeleteForms->count())

    @foreach($__galleryForDeleteForms as $__media)

        <form
                id="delete-media-{{ $__media->id }}"
                method="post"
                action="{{ route('admin.services.media.destroy',[$service,$__media->id]) }}"
                class="d-none">

            @csrf
            @method('DELETE')

        </form>

    @endforeach

@endif
