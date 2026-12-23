@extends('layouts.store')
@section('title','Xác thực đăng nhập · Bếp Sớm')
@section('content')
<section class="container page-section narrow"><div class="form-panel"><h1>Xác thực đăng nhập</h1><p>Nhập mã từ ứng dụng xác thực hoặc một mã khôi phục chưa dùng. Phiên xác thực có hiệu lực 5 phút.</p><form class="form-stack" method="post" action="{{ route('two-factor.verify') }}">@csrf<label for="code">Mã xác thực hoặc mã khôi phục<input id="code" name="code" autocomplete="one-time-code" required maxlength="30" autofocus></label><button class="button button-dark" type="submit">Xác thực</button></form><a class="text-link" href="{{ route('login') }}">Đăng nhập lại</a></div></section>
@endsection
