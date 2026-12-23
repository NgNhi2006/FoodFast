@extends('layouts.store')
@section('title','Phiên thao tác đã hết hạn · Bếp Sớm')
@section('content')
<div class="container page-section"><div class="empty-state"><h1>Phiên thao tác đã hết hạn.</h1><p>Tải lại trang trước khi gửi lại biểu mẫu. Nếu bạn vừa đặt hàng, hãy kiểm tra đơn hàng của mình trước.</p><a class="button button-dark" href="{{ route('orders') }}">Kiểm tra đơn hàng</a><a class="text-link" href="{{ route('home') }}">Về trang chủ</a></div></div>
@endsection
