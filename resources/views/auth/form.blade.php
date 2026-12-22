@extends('layouts.store')
@section('title',($register?'Đăng ký':'Đăng nhập').' · Bếp Ấm')
@section('content')
<section class="container auth-layout">
<div class="auth-art">@if($featuredMeal)@include('partials.food-picture',['filename'=>$featuredMeal->img1,'alt'=>$featuredMeal->tensp])@endif<div><h2>Món bạn thích,<br>đang chờ bạn.</h2><a href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a></div></div>
<div class="auth-panel"><a class="breadcrumb" href="{{ route('home') }}">Trở về Bếp Ấm</a><h1>{{ $register?'Tạo tài khoản.':'Chào mừng trở lại.' }}</h1><p>{{ $register?'Đăng ký để chọn món và theo dõi đơn hàng.':'Đăng nhập để tiếp tục đặt món.' }}</p>
<form class="form-stack" method="post" action="{{ route($register?'register.submit':'login.submit') }}">@csrf
<label for="username">Tên đăng nhập<input id="username" name="tendangnhap" maxlength="50" value="{{ old('tendangnhap') }}" autocomplete="username" required autofocus></label>
<label for="password">Mật khẩu<div class="password-field"><input id="password" name="matkhau" type="password" autocomplete="{{ $register?'new-password':'current-password' }}" maxlength="{{ $register?128:255 }}" @if($register) minlength="12" aria-describedby="password-help" @endif required><button type="button" data-password="password" aria-label="Hiện mật khẩu">Hiện</button></div></label>
@if($register)
<p class="form-note" id="password-help">Từ 12 đến 128 ký tự. Có thể dùng một cụm từ dài mà chỉ bạn biết.</p><label for="password-confirm">Nhập lại mật khẩu<input id="password-confirm" name="matkhau_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" required></label>
<label for="fullname">Họ và tên<input id="fullname" name="hoten" value="{{ old('hoten') }}" autocomplete="name" maxlength="100"></label>
<label for="email">Email nhận mã xác nhận<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="100" aria-describedby="email-help" required></label>
<p class="form-note" id="email-help">Bạn cần nhập mã gửi đến email này để hoàn tất đăng ký.</p>
@endif
<button class="button button-dark full" type="submit">{{ $register?'Đăng ký tài khoản':'Đăng nhập' }}<x-icon name="arrow"/></button>
</form><p class="auth-switch">{{ $register?'Đã có tài khoản?':'Chưa có tài khoản?' }} <a href="{{ route($register?'login':'register') }}">{{ $register?'Đăng nhập':'Đăng ký ngay' }}</a></p>
@unless($register)<a class="text-link" href="{{ route('password.request') }}">Quên mật khẩu?</a>@endunless
</div></section>
@endsection
