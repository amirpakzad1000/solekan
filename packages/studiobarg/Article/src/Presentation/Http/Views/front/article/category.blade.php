@extends('Front::layout.master')

@php
    $categoryName = is_object($category) ? ($category->name ?? __('article::front.uncategorized')) : __('article::front.uncategorized');
@endphp

@section('title', $metaTitle ?? __('article::front.articles_in_category', ['category' => $categoryName]) . ' | ' . config('app.name'))
@section('description', $metaDescription ?? __('article::front.articles_in_category', ['category' => $categoryName]))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::front.articles_in_category', ['category' => $categoryName]),
        'currentCrumb' => $categoryName,
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::front.no_articles_for_category',
        'emptyDescription' => null,
        'showExcerpt' => false,
    ])
@endsection
