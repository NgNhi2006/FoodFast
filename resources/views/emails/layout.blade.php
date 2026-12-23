<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light only">
<title>@yield('email-title')</title>
<style>
@media only screen and (max-width:480px){.email-outer{padding:16px 10px!important}.email-pad{padding-left:24px!important;padding-right:24px!important}.email-heading{font-size:30px!important;line-height:36px!important}}
</style>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f2;color:#29211c;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f3f4f2;">@yield('email-preheader')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f4f2;">
<tr><td class="email-outer" align="center" style="padding:32px 16px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background-color:#ffffff;border-radius:12px;">
<tr><td class="email-pad" style="padding:27px 36px 24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td><img src="{{ isset($message) ? $message->embed(public_path('brand/bep-som-logo.png')) : asset('brand/bep-som-logo.png') }}" width="96" height="88" alt="Bếp Sớm" style="display:block;border:0;width:96px;height:auto;"></td>
<td align="right" style="color:#665e57;font-size:12px;line-height:18px;">Tài khoản<br>của bạn</td>
</tr></table>
</td></tr>
<tr><td class="email-pad" style="padding:0 36px;"><div style="height:1px;line-height:1px;background-color:#e8e6e1;">&nbsp;</div></td></tr>
<tr><td class="email-pad" style="padding:32px 36px 30px;">
@yield('email-content')
</td></tr>
<tr><td class="email-pad" style="padding:0 36px 28px;">
<div style="height:1px;line-height:1px;background-color:#e8e6e1;">&nbsp;</div>
<p style="margin:18px 0 0;color:#665e57;font-size:12px;line-height:20px;">Email tự động từ Bếp Sớm. Vui lòng không trả lời thư này.</p>
@if($demo ?? false)<p style="margin:10px 0 0;color:#665e57;font-size:12px;line-height:20px;"><strong>Bản xem mẫu.</strong> Mã và đường dẫn minh họa không dùng để xác nhận tài khoản hay đổi mật khẩu.</p>@endif
</td></tr>
</table>
</td></tr></table>
</body>
</html>
