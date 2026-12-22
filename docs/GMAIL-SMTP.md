# Cấu hình gửi email FoodFastV2 bằng Gmail

Luồng khôi phục mật khẩu đã được triển khai và kiểm thử SMTP với hộp thư giả local. Gmail thật cần chủ tài khoản bật xác minh hai bước và tạo App Password; hiện chưa có thông tin này nên chưa gửi được email Gmail thật.

## 1. Chuẩn bị trên Google

1. Đăng nhập Gmail sẽ dùng gửi email FoodFast. Nên dùng một tài khoản riêng của cửa hàng.
2. Mở [Bảo mật tài khoản Google](https://myaccount.google.com/security), bật Xác minh 2 bước.
3. Mở [Mật khẩu ứng dụng](https://myaccount.google.com/apppasswords), tạo mật khẩu ứng dụng với tên `FoodFastV2`.
4. Giữ mã 16 ký tự để nhập tại máy. Không dùng mật khẩu đăng nhập Gmail, không gửi App Password vào chat hoặc chụp vào ảnh bàn giao.

Nếu không thấy mục Mật khẩu ứng dụng, kiểm tra loại tài khoản/chính sách tổ chức, chế độ Bảo vệ nâng cao hoặc cấu hình chỉ dùng khóa bảo mật. Không tắt xác minh hai bước để cố gửi SMTP. Google hướng dẫn tại [Đăng nhập bằng mật khẩu ứng dụng](https://support.google.com/accounts/answer/185833?hl=vi).

## 2. Nhập cấu hình tại máy

Trong PowerShell, chạy:

```powershell
cd D:\Website\FoodFastV2
powershell -ExecutionPolicy Bypass -File .\Configure-GmailSMTP.ps1
```

Script chỉ ghi `.env` bên trong FoodFastV2, hỏi địa chỉ Gmail và App Password bằng ô nhập ẩn, rồi gọi script khởi động lại đúng server local V2. Không in mật khẩu hoặc đưa mật khẩu vào tham số lệnh. Script đặt:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=dia-chi-gmail-cua-ban
MAIL_PASSWORD=app-password-nhap-tai-may
MAIL_FROM_ADDRESS=dia-chi-gmail-cua-ban
MAIL_FROM_NAME=FoodFast
MAIL_URL=null
```

`MAIL_SCHEME=smtps` và cổng 465 dùng TLS ngay khi kết nối. Không dùng giá trị `MAIL_ENCRYPTION=tls` của hướng dẫn Laravel cũ thay cho cấu hình đang có. Không tắt kiểm tra chứng chỉ. Google cũng hỗ trợ STARTTLS ở 587, nhưng cấu hình cung cấp ở đây dùng 465. [Tài liệu SMTP chính thức](https://developers.google.com/workspace/gmail/imap/imap-smtp).

## 3. Khởi động lại V2 và thử gửi

Laravel server khởi động từ `.env` cũ có thể vẫn giữ giá trị mail cũ. Wizard tự gọi `Restart-FoodFastV2.ps1`; script xác minh worker PHP phục vụ `127.0.0.1:8012` có đường dẫn trong V2 và đúng tiến trình artisan cha trước khi dừng. Nếu không khớp, script từ chối dừng. Script không dừng MySQL cũ hay web FootFast. Có thể chạy lại script restart riêng khi cần; không tắt toàn bộ PHP/MySQL.

Sau khi nhập cấu hình, chạy lệnh dưới đây, thay địa chỉ bằng hộp thư bạn muốn nhận thư thử:

```powershell
php artisan foodfast:mail-test dia-chi-nhan-cua-ban@example.com
```

Lệnh chỉ gửi email tới người nhận bạn chỉ định. Thông báo thành công có nghĩa SMTP đã chấp nhận thư; cần kiểm tra cả Inbox và Spam để xác nhận nhận được. Khi thử luồng Quên mật khẩu, dùng đúng tên đăng nhập và email đã lưu trong tài khoản. Không tự sửa email tài khoản cũ để gửi thử; chỉ sửa nếu chủ tài khoản xác nhận.

Nếu gửi lỗi: kiểm tra App Password 16 ký tự, địa chỉ gửi, mạng/cổng 465, đồng hồ máy và cấu hình cache. Không gửi nội dung `.env` hoặc log chứa thông tin nhạy cảm vào chat. Sau khi đổi mật khẩu Google, App Password có thể bị thu hồi và cần tạo lại theo hướng dẫn Google.

Gmail có giới hạn gửi; khi website có lượng gửi lớn cần chuyển nhà cung cấp email phù hợp. Việc cấu hình Gmail không thay thế HTTPS và các bước triển khai website thật.

## Kiểm thử đã thực hiện

- SMTP giả bind `127.0.0.1:2526`, không relay ra Internet, lưu thư thử trong file tạm ở `work/` rồi xóa sau kiểm thử.
- Trình duyệt yêu cầu Quên mật khẩu, nhận liên kết từ thư SMTP thật trong hộp thử, dùng liên kết đổi mật khẩu và kiểm tra liên kết không dùng lại được.
- Đã gửi thử qua Gmail SMTP thực tế với cấu hình do chủ máy nhập; SMTP chấp nhận thư. Người nhận cần kiểm tra Inbox và Spam để xác nhận thư đến.
- Giữ `MAIL_URL=null` khi cấu hình bằng các biến SMTP riêng. Giá trị rỗng `MAIL_URL=` khiến Laravel báo `Unsupported mail transport []`; wizard đã được sửa để ghi `null`.
- Kiểm thử khôi phục mật khẩu qua Gmail thật: chủ máy xác nhận nhận thư tại `tniw.dev@gmail.com`. Trên database riêng `foodfast_v2_test`, 9 kiểm tra trình duyệt đạt, gồm đổi mật khẩu, từ chối mật khẩu cũ, đăng nhập bằng mật khẩu mới, thu hồi phiên cũ và chặn dùng lại liên kết. Đã chạy thêm `AccountSecurityTest`: 18 bài, 172 assertions đạt. Kết quả tại `docs/password-reset-live-results.json`; ảnh desktop/mobile tại `docs/security-screenshots/forgot-real-smtp-*.png`.
- Đã xóa tài khoản, token và dữ liệu riêng của lần thử; không đổi mật khẩu tài khoản thật. Luồng thử dùng cùng controller/view/middleware V2, server thử riêng cổng 8013 và chỉ ghi vào `foodfast_v2_test`. Không thay đổi website cũ.
