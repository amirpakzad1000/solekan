@extends('Front::layout.master')

@php
    $locale = app()->getLocale();
    $tagName = $tag->getTitleForLocale($locale);
    $tagSlug = $tag->getSlugForLocale($locale);
@endphp

@section('title', $metaTitle ?? __('article::front.articles_with_tag', ['tag' => $tagName]) . ' | ' . config('app.name'))
@section('description', $metaDescription ?? __('article::front.articles_with_tag', ['tag' => $tagName]))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::front.articles_with_tag', ['tag' => $tagName]),
        'currentCrumb' => $tagName,
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::front.no_articles_for_tag',
        'emptyDescription' => null,
        'showExcerpt' => false,
    ])
@endsection
