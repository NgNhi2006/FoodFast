@extends('emails.layout')
@section('email-title','Xác nhận email Bếp Sớm')
@section('email-preheader','Mã xác nhận giúp bạn hoàn tất đăng ký tài khoản Bếp Sớm.')
@section('email-content')
<h1 class="email-heading" style="margin:0 0 14px;color:#29211c;font-size:34px;line-height:40px;font-weight:700;letter-spacing:-1px;">Xác nhận email<br>của bạn.</h1>
<p style="margin:0 0 28px;color:#665e57;font-size:15px;line-height:25px;">Bạn vừa đăng ký tài khoản Bếp Sớm. Nhập mã dưới đây vào trang xác nhận để hoàn tất.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#29211c;border-radius:8px;">
<tr><td align="center" style="padding:22px 12px 24px;">
<p style="margin:0 0 8px;color:#eee3d9;font-size:13px;line-height:20px;">Mã xác nhận</p>
<p dir="ltr" style="margin:0;color:#ffffff;font-family:Consolas,'Courier New',monospace;font-size:42px;font-weight:700;line-height:56px;letter-spacing:7px;white-space:nowrap;">{{ $code }}</p>
</td></tr></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td style="padding:14px 0 0;color:#665e57;font-size:12px;line-height:20px;">Hiệu lực <strong style="color:#29211c;">10 phút</strong></td>
<td align="right" style="padding:14px 0 0;color:#665e57;font-size:12px;line-height:20px;">Chỉ dùng một lần</td>
</tr></table>
<p style="margin:18px 0 28px;color:#665e57;font-size:13px;line-height:22px;">Chọn hoặc nhấn giữ mã để sao chép, rồi dán vào ô xác nhận.</p>
<p style="margin:0 0 5px;color:#29211c;font-size:13px;line-height:22px;font-weight:700;">Không phải bạn đăng ký?</p>
<p style="margin:0;color:#665e57;font-size:13px;line-height:22px;">Bạn có thể bỏ qua thư này. Tài khoản chỉ được tạo sau khi xác nhận. Không chia sẻ mã với người khác.</p>
@endsection
