@extends('layouts.store')
@section('title','Tin tức và món ăn · Bếp Ấm')
@section('content')
<section class="container page-section"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Tin tức</a><h1>Câu chuyện từ thực đơn.</h1><p>Khám phá thêm thông tin về những món ăn tại Bếp Ấm.</p></div></div><div class="news-grid">
@foreach($products as $product)<article class="news-item"><a href="{{ route('product',$product->masp) }}">@include('partials.food-picture',['filename'=>$product->img1,'alt'=>$product->tensp])</a><div><h2><a href="{{ route('product',$product->masp) }}">{{ $product->tensp }}</a></h2><p>{{ \Illuminate\Support\Str::limit($product->mota,180) }}</p><a class="text-link" href="{{ route('product',$product->masp) }}">Xem chi tiết <x-icon name="arrow"/></a></div></article>@endforeach
</div></section>
@endsection
