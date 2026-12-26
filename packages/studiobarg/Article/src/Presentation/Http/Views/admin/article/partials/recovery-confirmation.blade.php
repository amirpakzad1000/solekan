{{-- Only a successful server response carries this receipt. Never clear a newer backup from another tab. --}}
@if(is_array(session('article_editor_receipt')))
    <script>
    (function () {
        const receipt = @json(session('article_editor_receipt'));
        try {
            const saved = JSON.parse(localStorage.getItem(receipt.key));
            if (saved && saved.token === receipt.token) localStorage.removeItem(receipt.key);
        } catch { /* browser storage may be unavailable */ }
    })();
    </script>
@endif
