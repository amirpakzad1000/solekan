@if(is_file(public_path($mazer.'/static/js/components/dark.js')))
    <script src="{{ asset($mazer.'/static/js/components/dark.js') }}"></script>
@endif
@if(is_file(public_path($mazer.'/extensions/perfect-scrollbar/perfect-scrollbar.min.js')))
    <script src="{{ asset($mazer.'/extensions/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
@endif
@if(is_file(public_path($mazer.'/compiled/js/app.js')))
    <script src="{{ asset($mazer.'/compiled/js/app.js') }}"></script>
@endif
<script src="{{ asset('js/solekan-admin.js') }}" defer></script>
@stack('scripts')
