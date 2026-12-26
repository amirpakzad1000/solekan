@extends('Dashboard::master')

@section('title', 'سوالات متداول مقاله')

@section('content')
    @include('article::shared.partials.flash-messages')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="card-box pd-20 mb-30">
        <div class="d-flex justify-content-between flex-wrap mb-3">
            <h4 class="text-blue">{{ $translation->title }} — {{ $locale === 'fa' ? 'فارسی' : 'English' }}</h4>
            <a href="{{ route('admin.articles.workflow.show', $article->id) }}" class="btn btn-outline-secondary btn-sm">بازگشت به گردش کار</a>
        </div>
        <form method="POST" action="{{ route('admin.articles.editorial.faqs.save', [$article->id, $locale]) }}">
            @csrf
            @method('PUT')
            @include('article::admin.article.editorial.partials.faqs', ['faqItems' => $faqItems])
            <button type="submit" class="btn btn-primary mt-3">ذخیره سوالات متداول</button>
        </form>
    </div>
@endsection
