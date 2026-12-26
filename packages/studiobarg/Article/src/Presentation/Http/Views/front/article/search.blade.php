@extends('Front::layout.master')

@section('title', $metaTitle ?? __('article::front.search_results', ['query' => $search ?? '']) . ' | ' . config('app.name'))
@section('description', $metaDescription ?? __('article::front.search_results', ['query' => $search ?? '']))

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::front.search_results', ['query' => $search ?? '']),
        'currentCrumb' => $search ?? '',
    ])
    @include('article::front.article.partials.grid', [
        'emptyMessage' => 'article::front.no_search_results',
        'emptyDescription' => null,
        'showExcerpt' => true,
    ])
@endsection
