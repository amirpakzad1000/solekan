@extends('Front::layout.master')

@section('title', $metaTitle ?? __('article::front.articles_archive', ['label' => $archiveLabel]) . ' | ' . config('app.name'))
@section('description', $metaDescription ?? __('article::front.articles_archive', ['label' => $archiveLabel]))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::front.articles_archive', ['label' => $archiveLabel]),
        'currentCrumb' => $archiveLabel,
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::front.no_articles_for_archive',
        'emptyDescription' => null,
        'showExcerpt' => false,
    ])
@endsection
