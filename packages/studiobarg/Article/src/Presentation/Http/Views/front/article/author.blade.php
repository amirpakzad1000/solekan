@extends('Front::layout.master')

@php
    $authorName = $author?->name ?? __('article::front.anonymous');
@endphp

@section('title', __('article::front.articles_by_author', ['author' => $authorName]) . ' | ' . config('app.name'))
@section('description', __('article::front.articles_by_author', ['author' => $authorName]))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::front.articles_by_author', ['author' => $authorName]),
        'currentCrumb' => $authorName,
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::front.no_articles_for_author',
        'emptyDescription' => null,
        'showExcerpt' => false,
    ])
@endsection
