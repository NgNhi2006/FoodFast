@extends('layouts.store')
@section('title','Không tìm thấy trang · Bếp Sớm')
@section('content')
<div class="container page-section"><div class="empty-state"><h1>Không tìm thấy trang.</h1><p>Đường dẫn hoặc món bạn tìm không còn ở địa chỉ này. Hãy quay lại thực đơn để chọn món.</p><a class="button button-dark" href="{{ route('catalog') }}">Về thực đơn</a></div></div>
@endsection
