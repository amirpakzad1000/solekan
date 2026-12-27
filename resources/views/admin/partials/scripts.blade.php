@foreach($adminJs as $script)
    <script src="{{ asset($adminAssetRoot.'/'.$script) }}"></script>
@endforeach
<script src="{{ asset('js/solekan-admin.js') }}" defer></script>
@stack('scripts')
