# Bàn giao bảo mật tài khoản FoodFastV2

Phạm vi: chỉ `D:\Website\FoodFastV2` và các database `foodfast_v2*` trên MariaDB riêng cổng 3307/datadir trong V2. Không sửa, di chuyển, xóa file hay ghi database của web cũ. Không triển khai lên máy chủ thật.

## Cách dùng

Chạy `Start-FoodFastV2.cmd`. Mở http://127.0.0.1:8012/ hoặc http://127.0.0.1:8012/quan-tri.

Đăng nhập bằng mật khẩu hiện có. Migration băm mật khẩu cũ dạng văn bản, không đặt mật khẩu ngẫu nhiên cho người dùng và không đổi tên/email/quyền/kích hoạt tài khoản hiện có. Phiên trước đợt sửa cần đăng nhập lại. Mật khẩu cũ ngắn/yếu được yêu cầu đổi trước khi tiếp tục; mật khẩu đã băm nhưng chưa biết độ dài được kiểm tra yêu cầu đổi sau khi đăng nhập đúng.

Tài khoản `admin` tiếp tục là admin duy nhất được chủ dự án xác nhận. Không tự cấp quyền cho tài khoản nào khác. Trong menu tài khoản hoặc thanh quản trị, chọn **Bảo mật** để đổi mật khẩu, đăng xuất các phiên khác và thiết lập xác thực hai bước.

## Những phần đã sửa

| Phần | Hành vi hiện tại |
|---|---|
| Mật khẩu mới | 12–128 ký tự, xác nhận khi đăng ký/đổi/đặt lại; dùng cụm từ dài được, không nhận toàn khoảng trắng. Kiểm tra phía server cả URL mới và `.php`. |
| Lưu mật khẩu | Argon2id qua Laravel Hash. Migration chỉ băm bản V2; không còn so sánh mật khẩu văn bản khi đăng nhập. Bcrypt cũ được xác minh rồi nâng cấp khi đăng nhập. Bcrypt không chấp nhận đầu vào quá giới hạn byte của nó. |
| Khóa tài khoản | `enable=0` không đăng nhập được. Middleware kiểm tra tài khoản và phiên ở mọi request web có đăng nhập, kể cả trang công khai; giỏ hàng/CSRF/phiên cũ được hủy khi phiên không hợp lệ. |
| Thu hồi phiên | `session_version` tăng khi khóa/mở khóa, thay mật khẩu, đặt lại hoặc thu hồi phiên. Mở khóa không làm sống lại cookie cũ. Đổi mật khẩu cá nhân giữ phiên hiện tại và kết thúc phiên khác. |
| Admin cuối cùng | Không khóa/xóa admin đang hoạt động cuối cùng; admin đã bị khóa không được tính là người dự phòng. Dùng transaction và khóa các hàng admin theo cùng thứ tự, bảo vệ cả lúc hai thao tác chạy đồng thời. |
| Phân quyền | Giữ kiểm tra backend cho mọi nhóm quản trị và URL `.php`; đăng ký vẫn chỉ là khách hàng, không nhận role/session version/bí mật 2FA từ mass assignment. |
| Xác thực hai bước | TOTP bằng thư viện OTPHP 11.6.0, không tự viết thuật toán OTP. Thiết lập cần mật khẩu hiện tại và mã 6 chữ số; khóa chỉ tồn tại tạm 10 phút trước xác nhận, được mã hóa trong session. Secret lưu database được mã hóa. Có 8 mã khôi phục ngẫu nhiên, mỗi mã dùng một lần, chỉ hiển thị một lần. |
| Đăng nhập hai bước | Mật khẩu đúng chưa tạo phiên đầy đủ nếu đã bật 2FA. Phiên chờ 5 phút; kiểm tra lại khóa tài khoản/version, giới hạn thử và chặn dùng lại mã. Có thể dùng mã khôi phục khi mất thiết bị. Đặt lại mật khẩu không tự tắt 2FA. |
| Quên mật khẩu | Tên đăng nhập + email đã lưu, không gửi sang email tùy ý. Token ngẫu nhiên được băm trong DB, hết hạn 30 phút, dùng một lần. Không mở khóa tài khoản bị khóa; không đưa mật khẩu/mã/token vào old input hoặc nhật ký nghiệp vụ. |
| Giới hạn đăng nhập | Giới hạn theo cả tên tài khoản và IP, dùng chung giữa đăng nhập mới/legacy. Thao tác bảo mật có giới hạn riêng theo tài khoản và endpoint, tránh khóa nhầm các bước trong một luồng. |
| Nhật ký | Màn `/quan-tri/audit`: ai thực hiện, khi nào, hành động, loại dữ liệu, mã bản ghi và trường thay đổi. Không có thao tác xóa/sửa nhật ký qua web. Không lưu mật khẩu, OTP secret, recovery code hoặc reset token. Đây chưa phải hệ thống log chống sửa bởi quản trị database. |
| Dữ liệu liên quan | Không xóa nhóm đang có sản phẩm; không xóa tài khoản còn gắn với đơn hàng, có thể khóa để giữ lịch sử. Giữ các quy ước tiền và luồng xóa đơn/món đã đặt riêng như trước. |
| Danh sách lớn | Phân trang 25 bản ghi, tìm phía server trên cột nghiệp vụ cho phép; giữ từ khóa trong URL, không tìm trong mật khẩu/secret. Bảng tài khoản mobile ưu tiên đọc tên, có cuộn ngang; menu báo rõ có thể vuốt để xem thêm. |

Xác thực hai bước đã triển khai và kiểm thử, nhưng **không tự đăng ký 2FA thay cho chủ tài khoản admin**. Đăng nhập `admin`, vào Bảo mật, thêm khóa vào ứng dụng xác thực trên điện thoại và lưu mã khôi phục ở nơi riêng. Nếu mất cả điện thoại và mã khôi phục, cần quy trình xác minh chủ tài khoản với người vận hành; không có URL bỏ qua 2FA.

## Sao lưu và thử khôi phục

Đã tạo bản sao lưu trước khi sửa mật khẩu tại `storage/app/backups/before-security-*.sql.enc`. Bản này được mã hóa vì có dữ liệu xác thực cũ. Lệnh mới `php artisan foodfast:backup` tạo `.ffbackup`, gồm SQL và ảnh gốc, mã hóa bằng APP_KEY hiện tại. Không đặt backup trong public hoặc đưa lên Git. Phải giữ APP_KEY ở nơi riêng an toàn; thay/mất key sẽ ảnh hưởng giải mã backup và bí mật 2FA.

Đã khôi phục một bản `.ffbackup` vào `foodfast_v2_restore_test`, đối chiếu **20 bảng khớp** và xác minh **43 ảnh**. Lệnh `php artisan foodfast:restore-test TEN_FILE.ffbackup` chỉ cho phép đích thử cố định đang trống; chạy lại trên database có bảng bị từ chối. Không có lệnh này để ghi đè V2 live hay web cũ.

Database phục hồi/race thử được dọn sau khi lưu báo cáo. Để chạy lại khôi phục, tạo lại đích thử trống bằng người vận hành có quyền database trên server V2. Các executable MySQL dùng cấu hình `FOODFAST_MYSQL_BIN`, mặc định `C:/xampp/mysql/bin`. Chưa cấu hình lịch backup/offsite tự động; lệnh và bài thử khôi phục đã có.

## Gmail SMTP

Đã có luồng gửi email SMTP và script nhập cấu hình **Configure-GmailSMTP.ps1**. Hướng dẫn từng bước ở [GMAIL-SMTP.md](GMAIL-SMTP.md), dựa trên tài liệu Google hiện hành. Chủ tài khoản cần bật xác minh hai bước Google, tạo App Password và nhập tại máy. Không gửi App Password vào chat.

Chưa xác thực Gmail hay gửi email Internet thật vì chưa có App Password. Đã thử luồng qua SMTP local `127.0.0.1:2526`, không relay: trình duyệt nhận liên kết từ email thực tế trong hộp thử, đổi mật khẩu thành công, và liên kết dùng lại bị từ chối. Không tuyên bố mail đã đến Gmail thật.

## Kiểm thử

- `php artisan test --compact --log-junit=docs/security-tests.xml`: 47 bài, 1.300 assertion; 0 failure/error trong lượt cuối. Gồm 29 bài hồi quy và 18 bài bảo mật mới. Xem số chính xác trong XML.
- Ma trận quyền quản trị/legacy bảy HTTP method vẫn được chạy; có test CSRF thực. Đã thử route cache bật và tắt trong quá trình sửa.
- `work/security-race.php`: 3 lượt, mỗi lượt 2 tiến trình PHP cùng cố khóa hai admin. Một thao tác thành công, một bị chặn, còn đúng một admin hoạt động. Database riêng `foodfast_v2_race_test`, không dùng dữ liệu bàn giao.
- `work/security-ui.cjs`: 8 luồng bảo mật trên Chrome thật, hai context khách hàng để kiểm tra thu hồi phiên, context admin riêng; desktop 1440 px và mobile 390 px. Bao gồm admin cuối cùng, khóa/mở khóa, đổi mật khẩu, 2FA/recovery/replay, SMTP local/reset một lần và nhật ký/khách hàng bị 403. `security-ui-results.json`, ảnh `security-screenshots/`. Secret được che trong ảnh, không dùng ảnh chứa bí mật để bàn giao.
- `work/ui-audit.cjs`: 97 kiểm tra hồi quy trình duyệt, viewport 1440/768/390/360: đăng ký mới với xác nhận, giỏ hàng, tổng tiền, đặt/hủy, liên hệ, CRUD/upload ảnh, tìm/lọc và responsive. Script đã cập nhật để thử tìm quản trị phía server.
- Lighthouse snapshot: đăng nhập desktop và bảo mật tài khoản mobile Accessibility 100, không audit lỗi ở các mẫu đó. Không thay thế kiểm tra screen reader hoặc thiết bị thật.
- Review UI độc lập: hai phát hiện mobile đã được sửa và recapture (đọc tên tài khoản và gợi ý vuốt menu); verdict ship trong phạm vi UI đã review. Detector của form mới trả mảng rỗng.
- `work/security-baseline.php --verify`: dữ liệu nghiệp vụ và các trường tên/họ tên/email/kích hoạt/vai trò của tài khoản khớp baseline đầu đợt sửa; loại trừ thay đổi xác thực có chủ đích. `security-data-verification.json`.

Các bài tự động dùng `foodfast_v2_test`, rollback transaction. Các tài khoản/đơn/món/upload/email giả/phiên do UI tạo được dọn; không trộn với database bàn giao. Không thực hiện thao tác trên FootFast cũ trong đợt này.

## Còn cần trước khi đưa lên Internet

`php artisan foodfast:readiness` báo các cấu hình còn thiếu mà không thay đổi hệ thống. Đã chuẩn bị `.env.production.example`, nhưng không áp dụng đè `.env` local hay tự triển khai.

- HTTPS, web server production có document root trỏ vào `public`, cookie Secure, tài khoản database runtime có quyền giới hạn thay cho root local.
- SMTP thật và xác nhận thư đến hộp nhận; 2FA do chính chủ admin đăng ký trên thiết bị của mình.
- Lịch sao lưu/offsite và nơi giữ APP_KEY/mã khôi phục; kiểm tra lại phục hồi trên môi trường triển khai.
- Test thiết bị thật/screen reader, tải đồng thời thực tế và cấu hình mạng/máy chủ. Chưa có bằng chứng cho các phần này.

Không gọi hệ thống “không còn lỗi” hoặc “an toàn tuyệt đối”. Nguồn dữ liệu cũ vẫn là SQL đã nhập, chưa đối chiếu với website đang chạy ở nơi khác.
