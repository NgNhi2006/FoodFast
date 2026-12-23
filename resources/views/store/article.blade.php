@extends('layouts.store')
@section('title',$article->title.' · Bếp Sớm')
@section('content')
<article class="container page-section narrow">@if($preview)<p class="notice" role="status">Xem trước bài viết · {{ $article->status==='published'?'Đã xuất bản':'Chưa xuất bản' }}. Kiểm tra trên máy tính và điện thoại trước khi xuất bản.</p>@endif<a class="breadcrumb" href="{{ route('news') }}">Tin tức / {{ $article->title }}</a><h1>{{ $article->title }}</h1><p>{{ \App\Support\ShopSettings::time($article->updated_at,'d/m/Y') }}</p><div style="white-space:pre-line;max-width:70ch;line-height:1.9">{{ $article->body }}</div></article>
@endsection
