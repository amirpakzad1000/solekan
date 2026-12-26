<ul class="row g-3 list-unstyled mb-0">
    @foreach($links as $link)
        <li class="col-md-6 col-xl-4">
            <a href="{{ $link['url'] }}" class="d-block border rounded p-3 h-100">
                <span class="h5">{{ $link['title'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
