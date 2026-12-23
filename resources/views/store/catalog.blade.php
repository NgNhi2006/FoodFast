@extends('layouts.store')
@section('title','Thực đơn · Bếp Sớm')
@section('content')
<div class="container page-section">
<div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Thực đơn</a><h1>Thực đơn Bếp Sớm</h1><p class="catalog-intro">Chọn theo loại món, tìm phần ăn hợp ý bạn.</p></div>
<form class="search-form" method="get" action="{{ route('catalog') }}"><label class="sr-only" for="search">Tìm tên món</label><input id="search" type="search" name="timkiem" placeholder="Bạn muốn ăn món gì?" value="{{ $search }}">@if($selectedCategory)<input type="hidden" name="nhom_id" value="{{ $selectedCategory }}">@endif<button class="icon-button" aria-label="Tìm kiếm"><x-icon name="search"/></button></form></div>
@if($products->contains(fn($meal)=>\App\Support\FoodImage::frame($meal->img1)))@include('partials.food-illustration-note')@endif
<div class="catalog-layout">
<aside class="catalog-types"><h2>Loại món</h2><nav aria-label="Lọc theo loại món">
<a class="type-link" @if(!$selectedCategory) aria-current="true" @endif href="{{ route('catalog',array_filter(['timkiem'=>$search])) }}"><span>Tất cả món</span><small>{{ $categoryCounts->sum() }}</small></a>
@foreach($groups as $group)<a class="type-link" @if((string)$selectedCategory===(string)$group->id) aria-current="true" @endif href="{{ route('catalog',['nhom_id'=>$group->id,'timkiem'=>$search]) }}"><span>{{ $group->tennhom }}</span><small>{{ $categoryCounts[$group->id] ?? 0 }}</small></a>@endforeach
</nav>
<form class="type-select" method="get" action="{{ route('catalog') }}"><label for="menu-type">Loại món</label>@if($search!=='')<input type="hidden" name="timkiem" value="{{ $search }}">@endif<div><select id="menu-type" name="nhom_id"><option value="">Tất cả món ({{ $categoryCounts->sum() }})</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected((string)$selectedCategory===(string)$group->id)>{{ $group->tennhom }} ({{ $categoryCounts[$group->id] ?? 0 }})</option>@endforeach</select><button class="button button-dark" type="submit">Xem món</button></div></form>
</aside>
<div class="catalog-content">
<div class="filter-summary" role="status"><strong>{{ $products->count() }} món phù hợp</strong><div>@if($search!=='')<a class="filter-token" href="{{ route('catalog',array_filter(['nhom_id'=>$selectedCategory])) }}" aria-label="Từ khóa: {{ $search }} — Bỏ từ khóa">Từ khóa: {{ $search }} <span aria-hidden="true">×</span></a>@endif @if($selectedCategory)<a class="filter-token" href="{{ route('catalog',array_filter(['timkiem'=>$search])) }}" aria-label="{{ $groups->firstWhere('id',$selectedCategory)?->tennhom ?? 'Nhóm không tồn tại' }} — Bỏ lọc nhóm món">{{ $groups->firstWhere('id',$selectedCategory)?->tennhom ?? 'Nhóm không tồn tại' }} <span aria-hidden="true">×</span></a>@endif @if($search!=='' || $selectedCategory)<a class="text-button" href="{{ route('catalog') }}">Xóa bộ lọc</a>@endif</div></div>
@if($products->isEmpty())<div class="empty-state"><x-icon name="search"/><h2>Chưa tìm thấy món phù hợp.</h2><p>Thử tên món khác hoặc xem lại toàn bộ thực đơn.</p><a class="button button-dark" href="{{ route('catalog') }}">Xem tất cả món</a></div>
@else
@foreach($products->groupBy('nhom_id') as $groupId=>$meals)<section class="menu-group"><header class="menu-group-heading"><h2>{{ $groups->firstWhere('id',$groupId)?->tennhom ?? 'Món khác' }}</h2><span>{{ $meals->count() }} món</span></header><div class="product-grid">@foreach($meals as $product)@include('partials.product')@endforeach</div></section>@endforeach
@endif
</div></div></div>
@endsection
