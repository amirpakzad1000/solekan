@props([
    'html' => null,
    'delta' => null,
    'locale' => null,
])

{!! app(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class)->render($html, $delta, $locale ?? app()->getLocale()) !!}
