@extends('Front::layout.master')

@section('title', __('article::messages.index.title') . ' | ' . config('app.name'))
@section('description', __('article::messages.index.description'))

@push('head')
    <link rel="canonical" href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}">
@endpush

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
