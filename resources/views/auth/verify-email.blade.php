@extends('layouts.store')
@section('title','Xác nhận email · Bếp Sớm')
@section('content')
<section class="container page-section narrow"><div class="form-panel">
<h1>Xác nhận email</h1>
<p>Nhập mã 6 chữ số đã gửi đến <strong>{{ $maskedEmail }}</strong> để hoàn tất đăng ký. Mã có hiệu lực 10 phút.</p>
<form class="form-stack" method="post" action="{{ route('register.verify.submit') }}">@csrf
<label for="email-code">Mã xác nhận<input id="email-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" aria-describedby="email-code-help" required autofocus></label>
<p class="form-note" id="email-code-help">Có tối đa 5 lần nhập mã. Không chia sẻ mã với người khác.</p>
<button class="button button-dark" type="submit">Xác nhận và tạo tài khoản</button></form>
<p class="form-note">Chưa nhận được? Kiểm tra thư rác. Có thể gửi lại sau 60 giây; mã mới sẽ thay mã cũ.</p>
<form method="post" action="{{ route('register.resend') }}">@csrf<button class="button button-light" type="submit">Gửi lại mã</button></form>
<p><a class="text-link" href="{{ route('register') }}">Đổi thông tin đăng ký</a></p>
</div></section>
@endsection
