@extends('layouts.store')
@section('title','Giỏ hàng · Bếp Sớm')
@section('content')
@php($cartTotal=array_sum(array_map(fn($item)=>$item['price']*$item['quantity']*1000,$cart)))
@php($cartCount=array_sum(array_column($cart,'quantity')))
@php($deliveryFee=(int)($shopOperations['delivery_fee']??0)*1000)
<div class="container cart-page">
<nav class="breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Giỏ hàng</span></nav>
<header class="cart-heading"><div><h1>Giỏ hàng của bạn</h1><p>{{ $cart ? 'Những món bạn chọn, sẵn sàng cho một bữa ngon.' : 'Một món bánh ngon đang chờ bạn.' }}</p></div><a class="cart-back" href="{{ route('catalog') }}">Chọn thêm món <x-icon name="arrow"/></a></header>
@if(!$cart)
<section class="cart-empty"><div class="cart-empty-copy"><span class="cart-empty-icon"><x-icon name="bag"/></span><h2>Giỏ hàng còn trống.</h2><p>Ghé thực đơn, chọn món bạn thích rồi quay lại đây để đặt hàng nhé.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a></div><img src="{{ asset('brand/brand-hero.webp') }}" alt="Bánh và cà phê trên bàn" width="900" height="600"></section>
@else
<div class="cart-layout" data-cart>
<section class="cart-list" aria-labelledby="cart-list-title">
<div class="cart-section-heading"><h2 id="cart-list-title">Món đã chọn</h2><span><span data-cart-count>{{ $cartCount }}</span> phần · {{ count($cart) }} món</span></div>
<div class="cart-column-labels" aria-hidden="true"><span>Món ăn</span><span>Số lượng</span><span>Thành tiền</span></div>
@foreach($cart as $id=>$item)
<article class="basket-item" data-cart-item>
<a class="basket-photo" href="{{ route('product',$id) }}">@include('partials.food-picture',['filename'=>$item['image'],'alt'=>$item['name']])</a>
<div class="basket-description"><a href="{{ route('product',$id) }}">{{ $item['name'] }}</a><p>{{ number_format($item['price']*1000,0,',','.') }}đ <span>/ phần</span></p><form method="post" action="{{ route('cart.remove',$id) }}">@csrf<button class="basket-remove" type="submit" aria-label="Xóa {{ $item['name'] }} khỏi giỏ hàng"><x-icon name="trash"/>Bỏ món</button></form></div>
<form class="basket-quantity" method="post" action="{{ route('cart.update',$id) }}" data-cart-quantity>@csrf
<label class="sr-only" for="qty-{{ $id }}">Số lượng {{ $item['name'] }}</label>
<div class="basket-stepper"><button type="button" data-cart-step="-1" aria-label="Giảm số lượng {{ $item['name'] }}" @disabled($item['quantity']<=1)><x-icon name="minus"/></button><input id="qty-{{ $id }}" type="number" name="soluong" value="{{ $item['quantity'] }}" min="1" max="999" inputmode="numeric" required data-saved-quantity="{{ $item['quantity'] }}"><button type="button" data-cart-step="1" aria-label="Tăng số lượng {{ $item['name'] }}" @disabled($item['quantity']>=999)><x-icon name="plus"/></button></div>
<button type="submit" class="basket-save">Cập nhật</button>
</form>
<strong class="basket-subtotal" data-cart-subtotal>{{ number_format($item['price']*$item['quantity']*1000,0,',','.') }}đ</strong>
<p class="basket-status" data-cart-status role="status" aria-live="polite"></p>
</article>
@endforeach
<div class="cart-list-footer"><p><x-icon name="bag"/>Bạn có thể đổi số lượng trước khi đặt.</p><form method="post" action="{{ route('cart.clear') }}" data-confirm="Xóa toàn bộ món trong giỏ hàng?">@csrf<button class="basket-clear" type="submit">Xóa giỏ hàng</button></form></div>
</section>
<aside class="basket-checkout" aria-labelledby="checkout-title">
<h2 id="checkout-title">Thông tin nhận hàng</h2><p class="checkout-intro">Điền địa chỉ để hoàn tất đơn của bạn.</p>
<form class="form-stack basket-form" method="post" action="{{ route('checkout') }}" data-checkout>@csrf
<p>Phí giao: {{ number_format($deliveryFee,0,',','.') }}đ. {{ $shopOperations['service_area']??'' }} @if($shopOperations['preparation_minutes']??null)Chuẩn bị dự kiến {{ $shopOperations['preparation_minutes'] }} phút.@endif</p>
<div class="basket-fields">
<label for="hoten">Họ và tên<input id="hoten" name="hoten" value="{{ old('hoten',$account?->hoten?:session('user')) }}" autocomplete="name" placeholder="Tên người nhận" maxlength="200" required @error('hoten') aria-invalid="true" aria-describedby="hoten-error" @enderror>@error('hoten')<span id="hoten-error" class="field-error">{{ $message }}</span>@enderror</label>
<label for="dienthoai">Số điện thoại<input id="dienthoai" type="tel" name="dienthoai" value="{{ old('dienthoai') }}" autocomplete="tel" placeholder="Số liên hệ nhận hàng" maxlength="50" required @error('dienthoai') aria-invalid="true" aria-describedby="dienthoai-error" @enderror>@error('dienthoai')<span id="dienthoai-error" class="field-error">{{ $message }}</span>@enderror</label>
<label class="basket-field-wide" for="diachi">Địa chỉ nhận hàng<textarea id="diachi" name="diachi" autocomplete="street-address" placeholder="Số nhà, đường, phường/xã, tỉnh/thành" maxlength="200" rows="2" required @error('diachi') aria-invalid="true" aria-describedby="diachi-error" @enderror>{{ old('diachi') }}</textarea>@error('diachi')<span id="diachi-error" class="field-error">{{ $message }}</span>@enderror</label>
<label class="basket-field-wide" for="email">Email<input id="email" type="email" name="email" value="{{ old('email',$account?->email) }}" autocomplete="email" placeholder="Email nhận thông tin đơn hàng" maxlength="100" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<span id="email-error" class="field-error">{{ $message }}</span>@enderror</label>
</div>
<label for="customer-note">Ghi chú cho bếp<textarea id="customer-note" name="customer_note" rows="2" maxlength="2000">{{ old('customer_note') }}</textarea></label><label for="promotion-code">Mã khuyến mại (nếu có)<input id="promotion-code" name="promotion_code" maxlength="50" value="{{ old('promotion_code') }}"></label><p>Mã ưu đãi được kiểm tra khi đặt. Giá món được cập nhật theo thực đơn tại lúc chốt đơn.</p>
@php($paymentMethods = \App\Support\OrderOperations::PAYMENT_METHODS)
@php($selectedPayment = \App\Support\OrderOperations::paymentMethod(old('payment_method', 'cod')))
<div class="basket-payment-accordion" data-payment-picker>
    <span class="basket-payment-label" id="payment-picker-label">Phương thức thanh toán</span>
    <input type="hidden" name="payment_method" value="{{ $selectedPayment['id'] }}" data-payment-input>
    <button type="button" class="basket-payment-trigger" aria-expanded="false" aria-controls="payment-methods-panel" aria-labelledby="payment-picker-label payment-selected-title" data-payment-trigger>
        <span class="basket-payment-icon" data-payment-selected-icon aria-hidden="true"><x-icon :name="$selectedPayment['icon']"/></span>
        <span class="basket-payment-copy">
            <strong id="payment-selected-title" data-payment-selected-title>{{ $selectedPayment['title'] }}</strong>
            <span data-payment-selected-desc>{{ $selectedPayment['description'] }}</span>
        </span>
        <span class="basket-payment-chevron" aria-hidden="true"><x-icon name="chevron-down"/></span>
    </button>
    <div id="payment-methods-panel" class="basket-payment-panel" data-payment-panel role="radiogroup" aria-labelledby="payment-picker-label">
        <div class="basket-payment-panel-inner">
            @foreach($paymentMethods as $method)
                @php($isSelected = $method['id'] === $selectedPayment['id'])
                <button type="button" @class(['basket-payment-option', 'is-selected' => $isSelected]) role="radio" aria-checked="{{ $isSelected ? 'true' : 'false' }}" data-payment-option="{{ $method['id'] }}" data-title="{{ $method['title'] }}" data-description="{{ $method['description'] }}" data-show-qr="{{ ($method['show_qr'] ?? false) ? '1' : '0' }}">
                    <span class="basket-payment-icon" data-option-icon aria-hidden="true"><x-icon :name="$method['icon']"/></span>
                    <span class="basket-payment-copy">
                        <strong>{{ $method['title'] }}</strong>
                        <span>{{ $method['description'] }}</span>
                    </span>
                    <span class="basket-payment-check" aria-hidden="true"><x-icon name="check"/></span>
                </button>
            @endforeach
        </div>
    </div>
    @error('payment_method')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="basket-summary"><div><span>Tiền món · <span data-cart-count>{{ $cartCount }}</span> phần</span><span data-cart-total>{{ number_format($cartTotal,0,',','.') }}đ</span></div><div><span>Phí giao</span><span>{{ number_format($deliveryFee,0,',','.') }}đ</span></div><div class="basket-grand-total"><strong>Tổng trước ưu đãi</strong><strong data-cart-grand data-delivery-fee="{{ $deliveryFee }}">{{ number_format($cartTotal+$deliveryFee,0,',','.') }}đ</strong></div></div>
<button class="button button-dark basket-order" type="submit"><span data-checkout-label>{{ ($selectedPayment['show_qr'] ?? false) ? 'Đặt hàng & quét QR' : 'Đặt hàng' }}</span><x-icon name="arrow"/></button>
</form>
</aside>
</div>
@endif
</div>
@endsection
