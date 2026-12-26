@extends('auth.account-layout')
@section('title','Bảo mật tài khoản · Bếp Sớm')
@section('account-content')
<section class="ac-panel">
<header class="ac-heading"><div><h1>Bảo mật tài khoản</h1><p>Quản lý mật khẩu, thiết bị đăng nhập và xác thực hai bước.</p></div></header>
@if($account->password_change_required)<div class="notice error" role="alert">Mật khẩu hiện tại chưa đáp ứng yêu cầu mới. Hãy đổi mật khẩu trước khi tiếp tục sử dụng tài khoản.</div>@endif
<div class="ac-security">
<section class="ac-body"><h2>Đổi mật khẩu</h2><p>Mật khẩu mới có từ 6 đến 64 ký tự. Có thể dùng một cụm từ dài, dễ nhớ với riêng bạn.</p>
<form class="ac-sec-form" method="post" action="{{ route('account.password') }}">@csrf
<label class="ac-field" for="current-password">Mật khẩu hiện tại<input id="current-password" type="password" name="current_password" autocomplete="current-password" required maxlength="255"></label>

<label class="ac-field" for="new-password">Mật khẩu mới<input id="new-password" type="password" name="matkhau" autocomplete="new-password" required minlength="6" maxlength="64"></label>

<label class="ac-field" for="confirm-password">Nhập lại mật khẩu mới<input id="confirm-password" type="password" name="matkhau_confirmation" autocomplete="new-password" required minlength="6" maxlength="64"></label>

<button class="ac-primary" type="submit">Đổi mật khẩu</button></form></section>
@unless($account->password_change_required)

<section class="ac-body"><h2>Phiên đăng nhập</h2><p>Kết thúc các phiên trên thiết bị khác. Phiên đang dùng được giữ lại.</p>
<form class="ac-sec-form" method="post" action="{{ route('account.sessions') }}">@csrf<label class="ac-field" for="session-password">Mật khẩu hiện tại<input id="session-password" name="current_password" type="password" autocomplete="current-password" required></label>
<button class="ac-secondary" type="submit">Đăng xuất các phiên khác</button></form></section>

<section class="ac-body"><h2>Xác thực hai bước</h2>
@if(session('recovery_codes'))<div class="notice success"><div><strong>Lưu mã khôi phục ngay</strong><p>Mỗi mã dùng một lần khi không có ứng dụng xác thực. Các mã này chỉ hiển thị trong lần này.</p><ul>@foreach(session('recovery_codes') as $code)<li><code>{{ $code }}</code></li>@endforeach</ul></div></div>@endif
@if($account->two_factor_secret)<p>Đã bật. Đăng nhập cần thêm mã từ ứng dụng xác thực hoặc mã khôi phục.</p>
<form class="ac-sec-form" method="post" action="{{ route('two-factor.disable') }}" data-confirm="Tắt xác thực hai bước cho tài khoản này?">@csrf<label class="ac-field" for="disable-password">Mật khẩu hiện tại<input id="disable-password" name="current_password" type="password" autocomplete="current-password" required></label>
<label class="ac-field" for="disable-code">Mã xác thực hoặc mã khôi phục<input id="disable-code" name="code" autocomplete="one-time-code" required maxlength="30"></label>
<button class="ac-secondary danger" type="submit">Tắt xác thực hai bước</button></form>
@elseif($pending && $pending['expires']>=time())<p>Trong ứng dụng xác thực, thêm tài khoản bằng khóa thiết lập bên dưới. Chọn loại dựa trên thời gian (TOTP). Sau đó nhập mã 6 chữ số để xác nhận. Khóa này chỉ hiển thị trong 10 phút; không chia sẻ hoặc chụp vào tài liệu bàn giao.</p><p class="setup-secret"><code>{{ $pending['secret'] }}</code></p>
<form class="ac-sec-form" method="post" action="{{ route('two-factor.enable') }}">@csrf<label class="ac-field" for="setup-code">Mã xác thực 6 chữ số<input id="setup-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" required maxlength="6"></label>
<button class="ac-primary" type="submit">Xác nhận bật hai bước</button></form>
@else<p>Dùng ứng dụng xác thực trên điện thoại để tạo mã đăng nhập. Bạn sẽ nhận thêm mã khôi phục để cất ở nơi riêng.</p>
<form class="ac-sec-form" method="post" action="{{ route('two-factor.begin') }}">@csrf<label class="ac-field" for="setup-password">Mật khẩu hiện tại<input id="setup-password" name="current_password" type="password" autocomplete="current-password" required></label>
<button class="ac-primary" type="submit">Thiết lập xác thực hai bước</button></form>@endif
</section>@endunless</div></section>
@endsection
