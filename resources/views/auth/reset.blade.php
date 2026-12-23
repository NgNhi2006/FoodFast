@extends('layouts.store')
@section('title',($reset?'Đặt lại mật khẩu':'Quên mật khẩu').' · Bếp Sớm')
@section('content')
<section class="container page-section narrow"><div class="form-panel"><h1>{{ $reset?'Đặt lại mật khẩu':'Quên mật khẩu' }}</h1><p>{{ $reset?'Dùng mật khẩu mới từ 12 đến 128 ký tự.':'Nhập tên đăng nhập và email đã lưu trong tài khoản để nhận liên kết có hiệu lực 30 phút.' }}</p>
<form class="form-stack" method="post" action="{{ route($reset?'password.update':'password.email') }}">@csrf
<label for="reset-username">Tên đăng nhập<input id="reset-username" name="tendangnhap" autocomplete="username" maxlength="50" required value="{{ old('tendangnhap',request('tendangnhap')) }}"></label>
@if($reset)<input type="hidden" name="token" value="{{ request('token') }}"><label for="reset-password">Mật khẩu mới<input id="reset-password" name="matkhau" type="password" autocomplete="new-password" minlength="12" maxlength="128" required></label><label for="reset-confirm">Nhập lại mật khẩu mới<input id="reset-confirm" name="matkhau_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" required></label>
@else<label for="reset-email">Email đã đăng ký<input id="reset-email" type="email" name="email" autocomplete="email" maxlength="100" required value="{{ old('email') }}"></label>@endif
<button class="button button-dark" type="submit">{{ $reset?'Lưu mật khẩu mới':'Gửi hướng dẫn' }}</button></form><a class="text-link" href="{{ route('login') }}">Về đăng nhập</a></div></section>
@endsection
