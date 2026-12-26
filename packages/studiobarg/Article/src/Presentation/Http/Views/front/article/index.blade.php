@extends('Front::layout.master')
@section('title', $metaTitle ?? __('article::messages.index.title'))
@section('description', $metaDescription ?? __('article::messages.index.description'))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::messages.index.title'),
        'currentCrumb' => null,
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::messages.index.no_articles_found',
        'emptyDescription' => 'article::messages.index.no_articles_description',
        'showExcerpt' => false,
    ])
@endsection
