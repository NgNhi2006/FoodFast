@extends('layouts.store')
@section('title','Giỏ hàng · Bếp Ấm')
@section('content')
<div class="container page-section"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('catalog') }}">Thực đơn / Giỏ hàng</a><h1>Giỏ hàng của bạn.</h1><p>Xem lại món và điền thông tin nhận hàng.</p></div><a class="text-link" href="{{ route('catalog') }}">Chọn thêm món <x-icon name="arrow"/></a></div>
@if(!$cart)<div class="empty-state"><x-icon name="bag"/><h2>Giỏ hàng đang trống.</h2><p>Tìm một món bạn thích để bắt đầu.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn</a></div>
@else
@if(collect($cart)->contains(fn($item)=>\App\Support\FoodImage::frame($item['image'] ?? null)))@include('partials.food-illustration-note')@endif
<div class="checkout-grid"><div class="cart-items">
@foreach($cart as $id=>$item)<article class="cart-row"><a href="{{ route('product',$id) }}">@include('partials.food-picture',['filename'=>$item['image'],'alt'=>$item['name']])</a><div class="cart-row-body"><a class="product-name" href="{{ route('product',$id) }}">{{ $item['name'] }}</a><p>{{ number_format($item['price']*1000,0,',','.') }}đ / phần</p><div class="cart-row-controls"><form class="quantity-update" method="post" action="{{ route('cart.update',$id) }}">@csrf<label class="sr-only" for="qty-{{ $id }}">Số lượng {{ $item['name'] }}</label><input id="qty-{{ $id }}" type="number" name="soluong" value="{{ $item['quantity'] }}" min="1" max="999" required><button class="text-button">Cập nhật</button></form><form method="post" action="{{ route('cart.remove',$id) }}">@csrf<button class="text-button danger">Xóa</button></form></div></div><strong class="cart-subtotal">{{ number_format($item['price']*$item['quantity']*1000,0,',','.') }}đ</strong></article>@endforeach
<div class="cart-total"><span>Tổng đơn hàng</span><strong>{{ number_format(array_sum(array_map(fn($i)=>$i['price']*$i['quantity']*1000,$cart)),0,',','.') }}đ</strong></div>
<form method="post" action="{{ route('cart.clear') }}" data-confirm="Xóa toàn bộ món trong giỏ hàng?">@csrf<button class="text-button danger">Xóa tất cả món</button></form>
</div>
<aside class="checkout-panel"><h2>Thông tin nhận hàng</h2><form class="form-stack" method="post" action="{{ route('checkout') }}" data-checkout>@csrf
<label for="hoten">Họ và tên<input id="hoten" name="hoten" value="{{ old('hoten',$account?->hoten?:session('user')) }}" autocomplete="name" maxlength="200" required></label>
<label for="dienthoai">Số điện thoại<input id="dienthoai" type="tel" name="dienthoai" value="{{ old('dienthoai') }}" autocomplete="tel" maxlength="50" required></label>
<label for="diachi">Địa chỉ nhận hàng<textarea id="diachi" name="diachi" autocomplete="street-address" maxlength="200" rows="2" required>{{ old('diachi') }}</textarea></label>
<label for="email">Email<input id="email" type="email" name="email" value="{{ old('email',$account?->email) }}" autocomplete="email" maxlength="100" required></label>
<div class="payment-note"><x-icon name="box"/><span>Thanh toán khi nhận hàng</span></div><button class="button button-dark full" type="submit">Đồng ý đặt hàng <x-icon name="arrow"/></button>
</form></aside></div>
@endif
</div>
@endsection
