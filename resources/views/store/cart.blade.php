@extends('layouts.store')
@section('title','Giỏ hàng · Bếp Sớm')
@section('content')
@php($cartTotal=array_sum(array_map(fn($item)=>$item['price']*$item['quantity']*1000,$cart)))
@php($cartCount=array_sum(array_column($cart,'quantity')))
@php($deliveryFee=$checkoutQuote['fee']*1000)
@php($discount=$checkoutQuote['discount']*1000)
<div class="container cart-page">
<nav class="breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Giỏ hàng</span></nav>
<header class="cart-heading"><div><h1>Giỏ hàng của bạn</h1><p>{{ $cart ? 'Kiểm tra địa chỉ và món trước khi đặt hàng.' : 'Một món bánh ngon đang chờ bạn.' }}</p></div><a class="cart-back" href="{{ route('catalog') }}">Chọn thêm món <x-icon name="arrow"/></a></header>
@if(!$cart)
<section class="cart-empty"><div class="cart-empty-copy"><span class="cart-empty-icon"><x-icon name="bag"/></span><h2>Giỏ hàng còn trống.</h2><p>Ghé thực đơn, chọn món bạn thích rồi quay lại đây để đặt hàng nhé.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a></div><img src="{{ asset('brand/brand-hero.webp') }}" alt="Bánh và cà phê trên bàn" width="900" height="600"></section>
@else
<div class="cart-layout" data-cart>
<section class="cart-delivery ac-panel" aria-labelledby="delivery-title">
    <header>
        <h2 id="delivery-title"><x-icon name="pin"/>Địa chỉ nhận hàng</h2>
        <a class="ac-link" href="{{ route('account.addresses',['from'=>'cart','new'=>1]) }}"><x-icon name="plus"/>Thêm địa chỉ</a>
    </header>
    @if($addresses->isNotEmpty())
        <div class="cart-destination">
            <div><strong data-recipient></strong><span data-phone></span><p data-location></p></div>
            <button class="ac-secondary" type="button" aria-expanded="false" aria-controls="destinations" data-change>Thay đổi</button>
        </div>
        <div id="destinations" hidden>
            @foreach($addresses as $saved)
                <button type="button" class="cart-option" data-id="{{ $saved->id }}" data-name="{{ $saved->recipient }}" data-phone-number="{{ $saved->phone ?: $account?->phone }}" data-text="{{ $saved->full_address }}">
                    <span><strong>{{ $saved->recipient }}</strong> · {{ $saved->phone ?: $account?->phone }} @if($saved->is_default)<em>Mặc định</em>@endif<br>{{ $saved->full_address }}</span>
                    <x-icon name="check"/>
                </button>
            @endforeach
            <a class="ac-link" href="{{ route('account.addresses',['from'=>'cart']) }}">Quản lý địa chỉ</a>
        </div>
        <input type="hidden" name="address_id" form="checkout-form" value="{{ old('address_id',$selectedAddress?->id) }}">
    @endif
    <details open class="delivery-fields" data-check="{{ $errors->any() || old('diachi') || !$selectedAddress?->phone || !$account?->email ? 1 : 0 }}">
        <summary>Thông tin nhận hàng <span>Chỉnh riêng cho đơn này</span></summary>
<div class="basket-fields">
<label for="hoten">Họ và tên<input form="checkout-form" id="hoten" name="hoten" value="{{ old('hoten',$selectedAddress?->recipient ?: ($account?->hoten ?: session('user'))) }}" autocomplete="name" placeholder="Tên người nhận" maxlength="200" required @error('hoten') aria-invalid="true" aria-describedby="hoten-error" @enderror>@error('hoten')<span id="hoten-error" class="field-error">{{ $message }}</span>@enderror</label>
<label for="dienthoai">Số điện thoại<input form="checkout-form" id="dienthoai" type="tel" name="dienthoai" value="{{ old('dienthoai', $selectedAddress?->phone ?: $account?->phone) }}" autocomplete="tel" placeholder="Số liên hệ nhận hàng" maxlength="50" required @error('dienthoai') aria-invalid="true" aria-describedby="dienthoai-error" @enderror>@error('dienthoai')<span id="dienthoai-error" class="field-error">{{ $message }}</span>@enderror</label>
<label class="basket-field-wide" for="diachi">Địa chỉ nhận hàng<textarea form="checkout-form" id="diachi" name="diachi" autocomplete="street-address" placeholder="Số nhà, đường, phường/xã, tỉnh/thành" maxlength="200" rows="2" required @error('diachi') aria-invalid="true" aria-describedby="diachi-error" @enderror>{{ old('diachi', $selectedAddress?->full_address ?: $account?->default_address) }}</textarea>@error('diachi')<span id="diachi-error" class="field-error">{{ $message }}</span>@enderror</label>
<label class="basket-field-wide" for="email">Email<input form="checkout-form" id="email" type="email" name="email" value="{{ old('email',$account?->email) }}" autocomplete="email" placeholder="Email nhận thông tin đơn hàng" maxlength="100" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<span id="email-error" class="field-error">{{ $message }}</span>@enderror</label>
</div>
    </details>
</section>
<section class="cart-list" aria-labelledby="cart-list-title">
<div class="cart-section-heading"><h2 id="cart-list-title">Món đã chọn</h2><span><span data-cart-count>{{ $cartCount }}</span> phần · {{ count($cart) }} món</span></div>
<div class="cart-column-labels" aria-hidden="true"><span>Món ăn</span><span>Số lượng</span><span>Thành tiền</span></div>
@foreach($cart as $id=>$item)
<article class="basket-item" data-cart-item>
<a class="basket-photo" href="{{ route('product',$id) }}">@include('partials.food-picture',['filename'=>$item['image'],'alt'=>$item['name']])</a>
<div class="basket-description"><a href="{{ route('product',$id) }}">{{ $item['name'] }}</a><p>{{ number_format($item['price']*1000,0,',','.') }}đ <span>/ phần</span></p>
    @if(in_array($id, $unavailableProductIds, true))
        <p><strong class="field-error">Đã ngừng bán. Hãy bấm Bỏ món.</strong></p>
    @endif
    <form method="post" action="{{ route('cart.remove',$id) }}">@csrf<input type="hidden" name="return_address" data-remove-address value="{{ $selectedAddress?->id }}"><button class="basket-remove" type="submit" aria-label="Xóa {{ $item['name'] }} khỏi giỏ hàng"><x-icon name="trash"/>Bỏ món</button></form>
</div>
<form class="basket-quantity" method="post" action="{{ route('cart.update',$id) }}" data-cart-quantity data-quote-item="{{ $id }}">@csrf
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
<h2 id="checkout-title">Thanh toán</h2>
<form id="checkout-form" class="form-stack basket-form" method="post" action="{{ route('checkout') }}" data-checkout>@csrf
<p class="checkout-intro">{{ $shopOperations['service_area']??'' }} @if($shopOperations['preparation_minutes']??null)Chuẩn bị dự kiến {{ $shopOperations['preparation_minutes'] }} phút.@endif</p>
@php($paymentMethod = old('payment_method', $checkoutRecovery['payment_method'] ?? 'prepaid'))
<label for="customer-note">Ghi chú cho bếp<textarea id="customer-note" name="customer_note" rows="2" maxlength="2000">{{ old('customer_note', $checkoutRecovery['customer_note'] ?? '') }}</textarea></label>
<fieldset class="pay-options">
    <legend>Phương thức thanh toán</legend>
    <label><input type="radio" name="payment_method" value="prepaid" @checked($paymentMethod !== 'cod')>
        <span>Thanh toán trước<small>{{ collect(config('services.transfer'))->filter()->count() === 3 ? 'Chuyển khoản theo hướng dẫn sau khi đặt.' : 'Liên hệ cửa hàng sau khi đặt để nhận số tài khoản.' }}</small></span>
    </label>
    <label><input type="radio" name="payment_method" value="cod" @checked($paymentMethod === 'cod')>Thanh toán khi nhận hàng (COD)</label>
</fieldset>
@error('payment_method')<p class="field-error">Hãy chọn lại phương thức thanh toán.</p>@enderror
<div class="voucher" data-preview="{{ route('cart.preview') }}">
    <label for="promotion-code">Mã giảm giá</label>
    <div><input id="promotion-code" name="promotion_code" maxlength="50" placeholder="Nhập mã nếu có" value="{{ old('promotion_code') }}"><button class="ac-secondary" type="button" data-apply>Áp dụng</button></div>
    <p role="status" aria-live="polite" data-promo-result></p>
</div>
<input type="hidden" name="checkout_quote" value="{{ json_encode($checkoutQuote, JSON_FORCE_OBJECT) }}">
<div class="basket-summary">
    <div><span>Tiền món · <span data-cart-count>{{ $cartCount }}</span> phần</span><strong data-cart-total>{{ number_format($cartTotal,0,',','.') }}đ</strong></div>
    <div><span>Phí giao hàng</span><strong data-fee>+{{ number_format($deliveryFee,0,',','.') }}đ</strong></div>
    <div class="voucher-saving" @if(!$discount) hidden @endif><span>Giảm giá <b data-promo-name>{{ $checkoutQuote['promotion'] }}</b></span><strong data-saving>−{{ number_format($discount,0,',','.') }}đ</strong></div>
    <div class="basket-grand-total"><strong>Tổng thanh toán</strong><strong data-cart-grand>{{ number_format($cartTotal+$deliveryFee-$discount,0,',','.') }}đ</strong></div>
</div>
<button class="button button-dark basket-order" type="submit"><span data-checkout-label>{{ $priceReview ? 'Xác nhận tổng tiền và đặt hàng' : 'Đặt hàng' }}</span><x-icon name="arrow"/></button>
</form>
</aside>
</div>
@endif
</div>
@endsection
