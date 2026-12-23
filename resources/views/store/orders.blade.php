@extends('layouts.store')
@section('title','Đơn hàng của tôi · Bếp Sớm')
@section('content')
<div class="container page-section narrow"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Tài khoản / Đơn hàng</a><h1>Đơn hàng của bạn.</h1><p>Xem món đã đặt và thông tin nhận hàng.</p></div></div>
@forelse($orders as $order)
@php($method = \App\Support\OrderOperations::paymentMethodByCode((int) $order->pttt))
<article class="order-panel"><header><h2>Đơn hàng #{{ $order->id }}</h2><strong>{{ number_format($order->total*1000,0,',','.') }}đ</strong></header>
<p>{{ \App\Support\OrderOperations::STATUSES[$order->status] }} · {{ \App\Support\OrderOperations::PAYMENTS[$order->payment_status] }} · {{ $method['title'] }}</p>
@foreach($items->get($order->id,collect()) as $item)<div class="order-item">@include('partials.food-picture',['filename'=>$item->img,'alt'=>$item->tensp])<div><h3>{{ $item->tensp }}</h3><p>Số lượng: {{ $item->soluong }}</p></div><strong>{{ number_format($item->dongia*1000,0,',','.') }}đ</strong></div>@endforeach
<div class="order-address"><strong>{{ $order->name }}</strong><span>{{ $order->tel }} · {{ $order->email }}</span><span>{{ $order->address }}</span></div>
<footer><p>{{ $order->status==='pending'?'Bạn có thể hủy trước khi cửa hàng xác nhận.':'Liên hệ cửa hàng nếu cần trao đổi về đơn này.' }}</p><div>@if(($method['show_qr'] ?? false) && $order->payment_status !== 'paid' && !in_array($order->status,['cancelled','rejected']))<a class="button button-dark" href="{{ route('orders.payment',$order->id) }}">Thanh toán QR</a>@endif<a class="text-link" href="{{ route('contact',['topic'=>'don-hang','order_reference'=>(string)$order->id]) }}">Liên hệ người bán</a>@if($order->status==='pending')<form method="post" action="{{ route('orders.cancel',$order->id) }}" data-confirm="Hủy đơn hàng #{{ $order->id }}? Lịch sử đơn vẫn được giữ.">@csrf<button class="button button-outline danger">Hủy đơn hàng</button></form>@endif</div></footer></article>
@empty<div class="empty-state"><x-icon name="box"/><h2>Bạn chưa có đơn hàng nào.</h2><p>Chọn món và đặt đơn đầu tiên của bạn.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn</a></div>@endforelse
</div>
@endsection
