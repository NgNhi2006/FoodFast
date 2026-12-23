@extends('layouts.store')
@section('title',($register?'Đăng ký':'Đăng nhập').' · Bếp Sớm')
@section('content')
<section class="container account-page {{ $register?'account-registration':'account-login' }}" data-account-page>
<aside class="account-story"><img src="{{ asset('brand/brand-hero.webp') }}" alt="Bánh mới và cà phê trong ánh sáng buổi sáng" width="900" height="900"><div><h2>Một món ngon.<br>Một khoảng nghỉ.</h2><p>Bánh mặn, bánh ngọt và một ly bạn thích. Bếp Sớm dành chỗ cho những lựa chọn của bạn.</p><a href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a></div></aside>
<div class="account-content">
<nav class="account-tabs" aria-label="Tài khoản"><a href="{{ route('login') }}" @unless($register) aria-current="page" @endunless>Đăng nhập</a><a href="{{ route('register') }}" @if($register) aria-current="page" @endif>Đăng ký</a></nav>
<header class="account-heading"><h1>{{ $register?'Tạo tài khoản':'Chào mừng trở lại' }}</h1><p>{{ $register?'Đăng ký để đặt món và theo dõi đơn hàng.':'Đăng nhập để tiếp tục chọn món bạn thích.' }}</p></header>
<div class="account-feedback {{ session('error')||$errors->any()?'is-error':'' }}" data-auth-feedback role="status" aria-live="polite" tabindex="-1" @if(!session('success')&&!session('error')&&!$errors->any()) hidden @endif>{{ session('error')??session('success')??($errors->any()?'Kiểm tra lại thông tin bên dưới.':'') }}</div>
<form class="account-form {{ $register?'account-register-form':'' }}" method="post" action="{{ route($register?'register.submit':'login.submit') }}" @if($register) data-register-form @if($showVerification) hidden @endif @endif>@csrf
@if($register)
<div class="account-fields-pair"><label for="fullname"><span>Họ và tên <span class="account-optional">(không bắt buộc)</span></span><input id="fullname" name="hoten" value="{{ old('hoten',$pending['name']??'') }}" autocomplete="name" placeholder="Tên của bạn" maxlength="100" @error('hoten') aria-invalid="true" aria-describedby="hoten-error" @enderror><span id="hoten-error" class="account-field-error" data-auth-error="hoten">@error('hoten'){{ $message }}@enderror</span></label>
<label for="username">Tên đăng nhập<input id="username" name="tendangnhap" maxlength="50" value="{{ old('tendangnhap',$pending['username']??'') }}" autocomplete="username" placeholder="Tên dùng để đăng nhập" required @error('tendangnhap') aria-invalid="true" aria-describedby="username-error" @enderror><span id="username-error" class="account-field-error" data-auth-error="tendangnhap">@error('tendangnhap'){{ $message }}@enderror</span></label></div>
<label for="email">Email<input id="email" name="email" type="email" value="{{ old('email',$pending['email']??'') }}" autocomplete="email" placeholder="ban@email.com" maxlength="100" aria-describedby="email-help email-error" required @error('email') aria-invalid="true" @enderror><span id="email-error" class="account-field-error" data-auth-error="email">@error('email'){{ $message }}@enderror</span></label>
<p class="account-note" id="email-help">Mã xác nhận sẽ được gửi đến email này.</p>
<div class="account-fields-pair"><label for="password">Mật khẩu<div class="account-password"><input id="password" name="matkhau" type="password" autocomplete="new-password" minlength="12" maxlength="128" aria-describedby="password-help password-error" placeholder="Tạo mật khẩu" required @error('matkhau') aria-invalid="true" @enderror><button type="button" data-password="password" aria-label="Hiện mật khẩu">Hiện</button></div><span id="password-error" class="account-field-error" data-auth-error="matkhau">@error('matkhau'){{ $message }}@enderror</span></label>
<label for="password-confirm">Nhập lại mật khẩu<div class="account-password"><input id="password-confirm" name="matkhau_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" placeholder="Nhập lại mật khẩu" required @error('matkhau_confirmation') aria-invalid="true" aria-describedby="password-confirm-error" @enderror><button type="button" data-password="password-confirm" aria-label="Hiện mật khẩu">Hiện</button></div><span id="password-confirm-error" class="account-field-error" data-auth-error="matkhau_confirmation">@error('matkhau_confirmation'){{ $message }}@enderror</span></label></div>
<p class="account-note" id="password-help">Mật khẩu từ 12 đến 128 ký tự.</p>
<button class="button button-dark account-submit" type="submit"><span>Gửi mã xác nhận</span><x-icon name="arrow"/></button>
<p class="account-note account-next-note">Nhập mã ở bước tiếp theo, ngay trên trang này.</p>
@else
<label for="username">Tên đăng nhập<input id="username" name="tendangnhap" maxlength="50" value="{{ old('tendangnhap') }}" autocomplete="username" placeholder="Nhập tên đăng nhập" required @error('tendangnhap') aria-invalid="true" aria-describedby="username-error" @enderror><span id="username-error" class="account-field-error">@error('tendangnhap'){{ $message }}@enderror</span></label>
<label for="password"><span class="account-password-label"><span>Mật khẩu</span><a href="{{ route('password.request') }}">Quên mật khẩu?</a></span><div class="account-password"><input id="password" name="matkhau" type="password" autocomplete="current-password" maxlength="255" placeholder="Nhập mật khẩu" required @error('matkhau') aria-invalid="true" aria-describedby="password-error" @enderror><button type="button" data-password="password" aria-label="Hiện mật khẩu">Hiện</button></div><span id="password-error" class="account-field-error">@error('matkhau'){{ $message }}@enderror</span></label>
<button class="button button-dark account-submit" type="submit"><span>Đăng nhập</span><x-icon name="arrow"/></button>
@endif
</form>
@if($register)
<section class="account-verification" data-register-verification data-retry-after="{{ $pending['retryAfter']??0 }}" @unless($showVerification) hidden @endunless aria-labelledby="verification-heading">
<div class="account-code-heading"><span><x-icon name="mail"/></span><div><h2 id="verification-heading">Xác nhận email</h2><p>Mã đã gửi đến <strong data-masked-email>{{ $pending['maskedEmail']??'' }}</strong></p></div></div>
<form class="account-form" method="post" action="{{ route('register.verify.submit') }}" data-verify-form>@csrf
<label for="email-code">Mã xác nhận 6 số<input id="email-code" class="account-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" placeholder="000000" aria-describedby="code-help code-error" required @error('code') aria-invalid="true" @enderror><span id="code-error" class="account-field-error" data-auth-error="code">@error('code'){{ $message }}@enderror</span></label>
<p class="account-note" id="code-help">Mã có hiệu lực 10 phút, tối đa 5 lần nhập sai.</p>
<button class="button button-dark account-submit" type="submit"><span>Xác nhận và tạo tài khoản</span><x-icon name="arrow"/></button>
</form>
<div class="account-resend"><span>Chưa nhận được mã?</span><form method="post" action="{{ route('register.resend') }}" data-resend-form>@csrf<button type="submit" data-resend-button>Gửi lại mã</button></form></div>
<p class="account-note">Kiểm tra cả hộp thư rác. Mã mới sẽ thay mã cũ.</p><a class="account-edit" href="{{ route('register',['edit'=>1]) }}" data-edit-registration>Đổi thông tin đăng ký</a>
</section>
<section class="account-success" data-registration-success hidden tabindex="-1"><span><x-icon name="check"/></span><h2>Tài khoản đã sẵn sàng</h2><p>Email đã được xác nhận. Bạn có thể đăng nhập và bắt đầu chọn món.</p><a class="button button-dark account-submit" href="{{ route('login') }}">Đăng nhập <x-icon name="arrow"/></a></section>
@endif
<p class="account-switch">{{ $register?'Đã có tài khoản?':'Chưa có tài khoản?' }} <a href="{{ route($register?'login':'register') }}">{{ $register?'Đăng nhập':'Đăng ký ngay' }}</a></p>
</div></section>
@endsection
