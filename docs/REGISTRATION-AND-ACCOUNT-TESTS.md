# Xác nhận đăng ký và kiểm thử khóa tài khoản

Đã áp dụng trên V2 local tại `http://127.0.0.1:8012`. Không triển khai website thật.

## Đăng ký bằng email

1. Mở `/dang-ky`, nhập tên đăng nhập, mật khẩu và xác nhận mật khẩu, email bắt buộc; họ tên vẫn tùy chọn.
2. Bấm đăng ký để gửi email **Mã xác nhận đăng ký FoodFast**.
3. Giữ trang xác nhận trong cùng trình duyệt, nhập mã 6 chữ số trong 10 phút. Tài khoản chưa được tạo và chưa thể đăng nhập trước bước này.
4. Xác nhận thành công tạo tài khoản **khách hàng**, sau đó đăng nhập bằng mật khẩu đã chọn.

Nhập sai tối đa 5 lần; phải gửi mã mới để thử tiếp. Gửi lại cần chờ ít nhất 60 giây, có giới hạn request ở backend. Mã mới thay mã cũ. Mã chỉ dùng một lần, ràng buộc với phiên đăng ký. Không nhận `role`, `enable` hoặc thời điểm xác nhận do người dùng gửi. Mã và mật khẩu chờ chỉ lưu dạng hash; không ghi vào log. CSRF giữ nguyên.

Gửi email thất bại không tạo tài khoản hay bản ghi chờ mới. Gửi lại thất bại giữ mã trước và thời hạn cũ. Trùng tên khi xác nhận trả thông báo, không ghi đè tài khoản. Thông tin chờ quá hạn hơn một ngày được dọn khi có lần đăng ký tiếp theo; chưa có tác vụ nền dọn khi website không có lượt đăng ký.

Migration `2026_12_21_000001_add_registration_verifications` thêm bảng chờ `registration_verifications` và cột nullable `taikhoan.email_verified_at`. Tài khoản cũ không bị khóa hoặc bắt xác nhận hồi tố, không được đánh dấu đã xác nhận giả. Chức năng tạo tài khoản do admin quản lý vẫn giữ phạm vi trước đây. Cả `/dang-ky` và `/dangki.php` đều bắt buộc mã email khi đăng ký công khai.

## Kết quả kiểm thử

- Backend: **54 bài, 1.409 assertions đạt**, trên `foodfast_v2_test`, các giao dịch kiểm thử rollback. Báo cáo: `registration-security-tests.xml`.
- Chrome: **15 kiểm tra đạt**, trên database trống riêng `foodfast_v2_security_flow_test`: khóa/mở khóa khách, thu hồi phiên, từ chối đăng nhập khi khóa, phiên cũ không phục hồi; khách nhận 403; chặn khóa/xóa admin cuối cùng, kể cả URL `.php` và khi admin khác đã bị khóa.
- Đăng ký dùng Gmail SMTP thật tới `tniw.dev@gmail.com`; chủ máy xác nhận nhận thư. Dùng đúng mã trong thư được gửi để xác nhận. Trước xác nhận không đăng nhập được; sau xác nhận đăng nhập với quyền khách hàng. Mã sai, thời gian chờ gửi lại và phiên xác nhận đã dùng đều được kiểm tra.
- Ba lần hai tiến trình khóa hai admin đồng thời trên `foodfast_v2_race_test`: mỗi lần một thao tác thành công, một thao tác bị chặn, luôn còn đúng một admin hoạt động. Báo cáo `security-concurrency.json`.
- Backend kiểm tra thêm mã hết hạn, hết lượt thử, ràng buộc phiên, gửi lại thay mã cũ, lỗi SMTP không tạo dữ liệu, gửi lại lỗi giữ mã trước, tên đăng nhập bị lấy trong lúc chờ không bị ghi đè.
- Review ảnh render 1440px và 390px: không tràn ngang, đọc được nội dung, trường có nhãn, bàn phím số, autocomplete mã một lần, focus rõ; lỗi dùng khối thông báo chung của V2. Không thêm ảnh/chuyển động. Không chạy lại audit accessibility/performance toàn website trong đợt này.

Ảnh tại `security-screenshots/email-verification-desktop.png`, `email-verification-mobile.png`, `last-admin-retest-desktop.png`. Nguồn: ảnh chụp render local V2 trong khi chạy kiểm thử.

## Bảo toàn và dọn dẹp

- Backup mã hóa trước migration: `storage/app/backups/foodfast-20261221-151702-d2ca5253.ffbackup`.
- Checksum toàn bộ trường tài khoản có trước migration, gồm hash mật khẩu, trạng thái khóa và quyền, khớp sau migration: **3 tài khoản giữ nguyên**. Admin duy nhất vẫn là `admin`. Không có đăng ký thử trong database bàn giao. Báo cáo: `registration-data-verification.json`.
- Dữ liệu nghiệp vụ khớp baseline: `security-data-verification.json`.
- Đọc và so hash **6.303 file** trong FootFast cũ: không thay đổi, mất hoặc thêm file. Bằng chứng: `storage/app/migration/source-verification.json`. Không kết nối hoặc ghi vào database cũ; V2 bị ràng buộc ở `127.0.0.1:3307` và datadir trong V2.
- Đã dừng server thử 8013, xóa database flow/race, phiên của flow và file tạm chứa mã/mật khẩu. V2 local 8012 tiếp tục chạy. Database backend thử sẵn có được giữ để chạy lại test.

## Chạy lại

Từ V2: `php artisan test --log-junit docs/registration-security-tests.xml`. Cần database `foodfast_v2_test` đã migrate, cấu hình `.env.testing`, độc lập database bàn giao.

Kịch bản Chrome: `work/account-flow-test.cjs`, router: `work/account-flow-router.php`, fixture: `work/account-flow-fixtures.php`. Chuẩn bị `.env.flow` từ `.env.ui`, đổi DB_DATABASE thành `foodfast_v2_security_flow_test`; chạy fixture để tạo schema trống và tài khoản ngẫu nhiên. Chạy router bằng `php -S 127.0.0.1:8013 -t public work/account-flow-router.php`, sau đó `node work/account-flow-test.cjs`. SMTP đọc tại máy từ cấu hình V2, không in bí mật. Kết thúc: dừng router, chạy `php work/account-flow-fixtures.php --cleanup`, xóa `.env.flow` tạm. Không dùng router/fixture thử trên máy chủ thật.

SMTP và người nhận đã được xác nhận cho lần thử này; không bảo đảm mọi lần gửi đều nhận tức thì. Không tuyên bố hệ thống không còn lỗi.
