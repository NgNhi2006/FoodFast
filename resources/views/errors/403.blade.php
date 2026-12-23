@extends('layouts.store')
@section('title','Không có quyền truy cập · Bếp Sớm')
@section('content')
<div class="container page-section"><div class="empty-state"><h1>Bạn không có quyền truy cập.</h1><p>Khu vực này dành cho quản trị viên. Bạn vẫn có thể chọn món và quản lý đơn hàng của mình.</p><a class="button button-dark" href="{{ route('catalog') }}">Về thực đơn</a><a class="text-link" href="{{ route('orders') }}">Đơn hàng của tôi</a></div></div>
@endsection
