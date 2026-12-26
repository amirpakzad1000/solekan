@if(!empty($readingContent->headings))
    <details class="article-toc" id="article-toc" open>
        <summary><i class="far fa-list" aria-hidden="true"></i> {{ __('article::messages.show.table_of_contents') }}</summary>
        <nav aria-label="{{ __('article::messages.show.table_of_contents') }}">
            <ul class="list-unstyled mb-0">
                @foreach($readingContent->headings as $heading)
                    <li class="article-toc-level-{{ $heading['level'] }}">
                        <a href="#{{ $heading['id'] }}">{{ $heading['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </details>
@endif
