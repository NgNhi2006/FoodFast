@extends('layouts.store')
@section('title','Chuyện Bếp Sớm · Món ngon và chuyện của tiệm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/journal.css') }}?v={{ filemtime(public_path('css/journal.css')) }}">
@endpush
@section('content')
<div class="journal-page container">
    <header class="journal-heading"><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Chuyện Bếp Sớm</a><h1>Chuyện Bếp Sớm</h1><p>Chuyện của tiệm, những món nên thử và gợi ý cho bữa ăn hằng ngày.</p></header>
    <nav class="journal-topics" aria-label="Chủ đề bài viết"><a href="{{ route('news') }}" @if(!$selectedTopic) aria-current="page" @endif>Tất cả bài viết</a>@foreach(\App\Support\ShopJournal::CATEGORIES as $key=>$label)<a href="{{ route('news',['chu-de'=>$key]) }}" @if($selectedTopic===$key) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
    @if(($shopContent['news_published']??false) && !empty($shopContent['news_title']))<aside class="journal-announcement"><h2>{{ $shopContent['news_title'] }}</h2><p>{{ $shopContent['news_body']??'' }}</p></aside>@endif
    @if($featuredArticle)
    <article class="journal-featured" aria-labelledby="featured-story-title">
        <a class="journal-featured-photo" href="{{ route('news.article',$featuredArticle->id) }}" aria-label="Đọc bài: {{ $featuredArticle->title }}">@include('partials.journal-picture',['article'=>$featuredArticle,'alt'=>'','eager'=>true])</a>
        <div class="journal-featured-copy"><div class="journal-meta"><span>{{ $featuredArticle->categoryLabel }}</span><span>{{ $featuredArticle->readingMinutes }} phút đọc</span></div><h2 id="featured-story-title"><a href="{{ route('news.article',$featuredArticle->id) }}">{{ $featuredArticle->title }}</a></h2><p>{{ $featuredArticle->summary }}</p><div class="journal-featured-bottom"><a class="button button-dark" href="{{ route('news.article',$featuredArticle->id) }}">Đọc chuyện của tiệm <x-icon name="arrow"/></a>@if($featuredArticle->created_at)<time datetime="{{ \Carbon\Carbon::parse($featuredArticle->created_at)->toIso8601String() }}">{{ \App\Support\ShopSettings::time($featuredArticle->created_at,'d/m/Y') }}</time>@endif</div></div>
    </article>
    @endif
    @php($remainingArticles=$articles->getCollection()->reject(fn($post)=>$featuredArticle && $post->id===$featuredArticle->id))
    @if($articles->isEmpty())
    <section class="journal-empty"><h2>Chưa có bài trong chủ đề này</h2><p>Khi có món mới hoặc thông báo từ tiệm, bài viết sẽ xuất hiện ở đây. Bạn có thể đọc những câu chuyện đã đăng.</p><a class="button button-dark" href="{{ route('news') }}">Xem tất cả bài viết <x-icon name="arrow"/></a></section>
    @else
    @if($remainingArticles->isNotEmpty())<section class="journal-list" aria-labelledby="journal-list-title"><div class="journal-list-heading"><h2 id="journal-list-title">{{ $selectedTopic ? \App\Support\ShopJournal::CATEGORIES[$selectedTopic] : 'Đọc thêm từ Bếp Sớm' }}</h2><span>{{ $articles->total() }} bài viết{{ $selectedTopic?' trong chủ đề':'' }}</span></div><div class="journal-grid">@foreach($remainingArticles as $article)@include('partials.journal-card',['article'=>$article])@endforeach</div></section>@endif
    @if($articles->hasPages())<nav class="journal-pagination" aria-label="Phân trang Chuyện Bếp Sớm">@if($articles->previousPageUrl())<a class="text-link" href="{{ $articles->previousPageUrl() }}">Trang trước</a>@endif<span>Trang {{ $articles->currentPage() }} / {{ $articles->lastPage() }}</span>@if($articles->nextPageUrl())<a class="text-link" href="{{ $articles->nextPageUrl() }}">Trang sau <x-icon name="arrow"/></a>@endif</nav>@endif
    @endif
</div>
@endsection
