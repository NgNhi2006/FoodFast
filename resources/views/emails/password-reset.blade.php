@extends('emails.layout')
@section('email-title','Đặt lại mật khẩu Bếp Sớm')
@section('email-preheader','Bạn vừa yêu cầu đặt lại mật khẩu Bếp Sớm. Liên kết có hiệu lực 30 phút.')
@section('email-content')
<h1 class="email-heading" style="margin:0 0 14px;color:#29211c;font-size:34px;line-height:40px;font-weight:700;letter-spacing:-1px;">Đặt lại<br>mật khẩu.</h1>
<p style="margin:0 0 28px;color:#665e57;font-size:15px;line-height:25px;">Bạn vừa yêu cầu đổi mật khẩu Bếp Sớm. Nhấn nút bên dưới để chọn mật khẩu mới.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td align="center" bgcolor="#a63c0b" style="background-color:#a63c0b;border-radius:8px;mso-padding-alt:18px 20px;">
<a href="{{ $url }}" style="display:block;padding:18px 20px;color:#ffffff;font-size:16px;line-height:24px;font-weight:700;text-align:center;text-decoration:none;border-radius:8px;">Đặt lại mật khẩu</a>
</td></tr></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td style="padding:14px 0 0;color:#665e57;font-size:12px;line-height:20px;">Hiệu lực <strong style="color:#29211c;">30 phút</strong></td>
<td align="right" style="padding:14px 0 0;color:#665e57;font-size:12px;line-height:20px;">Chỉ dùng một lần</td>
</tr></table>
<p style="margin:28px 0 8px;color:#29211c;font-size:13px;line-height:22px;font-weight:700;">Nếu nút không mở được</p>
<p style="margin:0 0 8px;color:#665e57;font-size:13px;line-height:22px;">Sao chép và dán đường dẫn sau vào trình duyệt:</p>
<p style="margin:0 0 28px;font-size:12px;line-height:20px;word-break:break-all;overflow-wrap:anywhere;"><a href="{{ $url }}" style="color:#a63c0b;text-decoration:underline;word-break:break-all;overflow-wrap:anywhere;">{{ $url }}</a></p>
<p style="margin:0 0 5px;color:#29211c;font-size:13px;line-height:22px;font-weight:700;">Không phải bạn yêu cầu?</p>
<p style="margin:0;color:#665e57;font-size:13px;line-height:22px;">Bỏ qua email này; mật khẩu hiện tại vẫn giữ nguyên. Không chia sẻ liên kết. Xác thực hai bước vẫn được giữ sau khi đổi mật khẩu.</p>
@endsection
