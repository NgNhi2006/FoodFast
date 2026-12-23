@extends('layouts.store')
@php
    $article=\App\Support\ShopJournal::decorate($article);
    $blocks=collect(preg_split('/\R\s*\R/u',trim($article->body),-1,PREG_SPLIT_NO_EMPTY))->map(fn($text,$index)=>['text'=>$text,'heading'=>str_starts_with($text,'## '),'id'=>'bai-viet-phan-'.$index]);
    $contents=$blocks->where('heading',true);
@endphp
@section('title',$article->title.' · Chuyện Bếp Sớm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/journal.css') }}?v={{ filemtime(public_path('css/journal.css')) }}">
<script defer src="{{ asset('js/journal.js') }}?v={{ filemtime(public_path('js/journal.js')) }}"></script>
@endpush
@section('content')
<div class="journal-page journal-article container">
    @if($preview)<p class="notice" role="status">Xem trước bài viết · {{ $article->status==='published'?'Đã xuất bản':'Chưa xuất bản' }}. Kiểm tra trên máy tính và điện thoại trước khi xuất bản.</p>@endif
    <nav class="breadcrumb" aria-label="Đường dẫn bài viết"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('news') }}">Chuyện Bếp Sớm</a></nav>
    <article class="journal-reading-layout">
        <header class="journal-article-header"><div class="journal-meta"><a href="{{ route('news',['chu-de'=>$article->category]) }}">{{ $article->categoryLabel }}</a>@if($article->created_at)<time datetime="{{ \Carbon\Carbon::parse($article->created_at)->toIso8601String() }}">{{ \App\Support\ShopSettings::time($article->created_at,'d/m/Y') }}</time>@endif<span>{{ $article->readingMinutes }} phút đọc</span></div><h1>{{ $article->title }}</h1>@if($article->excerpt)<p>{{ $article->excerpt }}</p>@endif</header>
        <figure class="journal-article-cover">@include('partials.journal-picture',['article'=>$article,'eager'=>true])</figure>
        @if($contents->isNotEmpty())
        <nav class="journal-sidebar-left" aria-label="Mục lục bài viết"><details class="journal-toc" data-journal-toc open><summary>Trong bài này <x-icon name="arrow"/></summary><ol>@foreach($contents as $item)<li><a href="#{{ $item['id'] }}">{{ trim(substr($item['text'],3)) }}</a></li>@endforeach</ol></details><a class="journal-back-link" href="{{ route('news') }}">Tất cả câu chuyện <x-icon name="arrow"/></a></nav>
        @endif
        <div class="journal-prose">@foreach($blocks as $block)@if($block['heading'])<h2 id="{{ $block['id'] }}">{{ trim(substr($block['text'],3)) }}</h2>@else<p>{{ $block['text'] }}</p>@endif @endforeach</div>
        <aside class="journal-sidebar-right" aria-label="Gợi ý từ Bếp Sớm">
            @if(isset($relatedProducts) && $relatedProducts->isNotEmpty())<section class="journal-products" aria-labelledby="journal-products-title"><h2 id="journal-products-title">Các món trong câu chuyện</h2><div class="product-grid">@foreach($relatedProducts as $product)<article class="product-card journal-related-card"><a class="journal-related-link" href="{{ route('product',$product->masp) }}"><span class="journal-related-photo">@include('partials.food-picture',['filename'=>$product->img1,'alt'=>'','imageWidth'=>360])</span><span class="journal-related-copy"><strong>{{ $product->tensp }}</strong><span class="journal-related-price">{{ number_format($product->dongiamoi*1000,0,',','.') }}đ</span></span></a></article>@endforeach</div><a class="text-link" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a></section>@endif
            <div class="journal-sidebar-contact"><h2>Cần hỏi về món?</h2><p>Gửi lời nhắn cho tiệm trước khi đặt nếu bạn cần trao đổi thêm.</p><a class="text-link" href="{{ route('contact') }}">Liên hệ Bếp Sớm <x-icon name="arrow"/></a></div>
        </aside>
        <footer class="journal-article-footer"><span>Bếp Sớm · Bánh và cà phê</span><a class="text-link" href="{{ route('news') }}">Tất cả câu chuyện <x-icon name="arrow"/></a></footer>
    </article>
    @if(isset($moreArticles) && $moreArticles->isNotEmpty())<section class="journal-more" aria-labelledby="journal-more-title"><div class="journal-section-heading"><h2 id="journal-more-title">Đọc tiếp từ Bếp Sớm</h2></div><div class="journal-grid">@foreach($moreArticles as $article)@include('partials.journal-card',['article'=>$article])@endforeach</div></section>@endif
</div>
@endsection
