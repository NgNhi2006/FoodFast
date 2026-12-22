# Bàn giao sửa quyền và giao diện FoodFastV2

Cập nhật bảo mật tài khoản sau đợt giao diện này: xem [SECURITY-HARDENING.md](SECURITY-HARDENING.md) và [GMAIL-SMTP.md](GMAIL-SMTP.md).

## Mở dự án

Chạy `Start-FoodFastV2.cmd` trong `D:\Website\FoodFastV2`.

- Cửa hàng: http://127.0.0.1:8012/
- Quản trị: http://127.0.0.1:8012/quan-tri
- MariaDB riêng: `127.0.0.1:3307`, database `foodfast_v2`, datadir `D:\Website\FoodFastV2\storage\app\mysql`.
- PHP, Laravel, MariaDB và font nội bộ đã có trên máy này. Không cần build frontend để chạy Blade/CSS/JS.

Tài khoản **admin** đã được chủ dự án xác nhận và cấp quyền admin. Không đổi mật khẩu hoặc tạo mật khẩu mặc định. Các tài khoản `bac11`, `vuthibac` hiện là khách hàng. Nếu trình duyệt đang đăng nhập khách hàng, đăng xuất rồi đăng nhập bằng tài khoản `admin` để xem quản trị.

## Phân quyền đã triển khai

Migration `2026_12_20_000001_add_account_role` thêm `taikhoan.role`, enum `customer/admin`, mặc định `customer`. Migration giữ nguyên tài khoản và các cột cũ; không tự cấp admin. Chỉ tài khoản đã xác nhận được cấp quyền bằng lệnh CLI `php artisan foodfast:grant-admin admin` trong database V2.

`RequireAdmin` đọc vai trò từ database mỗi request. `ProtectAdminPaths` bảo vệ cả đường dẫn quản trị và 18 URL `.php` quản trị trước middleware chống request giả mạo. Các route quản trị cũng có `RequireAdmin` riêng. Khách chưa đăng nhập chuyển đến đăng nhập, khách hàng nhận 403; phương thức không hỗ trợ của admin nhận 405 hoặc bị CSRF chặn nếu thiếu bằng chứng hợp lệ. GET xóa cũ chỉ chuyển về danh sách, không xóa dữ liệu.

Đăng ký chỉ nhận các trường được validation cho phép. `Account` không cho mass assign `role`; form đăng ký và form cập nhật tài khoản không thể nâng vai trò, kể cả gửi thêm `role`, `is_admin` hoặc giả vai trò trong session. Không có giao diện đổi vai trò mới. Menu Quản trị chỉ xuất hiện khi tài khoản có vai trò admin.

Giữ CSRF, validation, giới hạn request đăng nhập/đăng ký/liên hệ và xác nhận thao tác xóa. Đã sửa thứ tự middleware theo Laravel 13 (`PreventRequestForgery`, không dùng tên middleware cũ). Đã kiểm thử riêng request admin thiếu token nhận 419 khi không có bằng chứng nguồn gốc hợp lệ.

Đơn khách hàng chỉ được xem/hủy qua liên kết `order_accounts`. Tên người nhận không được dùng để suy luận sở hữu. Đơn nhập cũ chưa có liên kết sở hữu vẫn được giữ và xem trong quản trị; không tự gán cho một khách chỉ vì trùng tên.

Ứng dụng từ chối khởi động nếu tên database không thuộc `foodfast_v2`/`foodfast_v2_*`, host/port khác `127.0.0.1:3307`, dùng DB_URL ghi đè, hoặc datadir không nằm trong V2.

## Giao diện

Đã nâng cấp khung dùng chung của trang chủ, thực đơn, chi tiết và bốn ảnh, đăng nhập/đăng ký, giỏ/đặt hàng, đơn khách, liên hệ, tin tức, giới thiệu; sáu nhóm quản trị và các form; các trang 403/404/419 và trạng thái trống/lỗi/thành công/đang gửi/disabled.

Cam FoodFast, chữ Familjen Grotesk nội bộ, nền trắng/đào nhạt, ảnh món thực tế. Trang chủ dùng hai ảnh món kẹp nội dung trên desktop, một ảnh trên điện thoại. Không thêm ưu đãi, đánh giá hoặc cam kết kinh doanh. Toàn bộ 10 món hiển thị theo thứ tự ổn định.

Tìm kiếm và nhóm món dùng query `timkiem`, `nhom_id`; giữ điều kiện khi kết hợp, tải lại hoặc chia sẻ URL. Có số kết quả, trạng thái đang chọn, xóa từng điều kiện, xóa hết và trạng thái không tìm thấy.

Bảng quản trị có cuộn ngang trong vùng bảng, đầu bảng và cột thao tác cố định; trang không tràn ngang. Form giữ đầy đủ trường cũ, ghi rõ đơn vị nghìn đồng và cách giữ bốn ảnh. Nút lưu ở cuối form, không nổi che trường nhập. Chuyển động ngắn, native scroll, focus rõ và `prefers-reduced-motion` tắt hiệu ứng.

48 bản ảnh WebP dẫn xuất đã được tạo ở `public/food-images`; ảnh gốc trong `public/upload` không bị sửa. Ảnh mới upload chưa có bản dẫn xuất vẫn dùng ảnh gốc bình thường. Có thể tạo lại dẫn xuất bằng `php work/prepare-images.php`. Nguồn và hash ảnh gốc nằm trong `image-provenance.json`.

## Kiểm thử và bằng chứng

- `php artisan test --compact`: **29 bài đạt, 1.128 assertion**, trên `foodfast_v2_test`, dùng transaction rollback. Đã chạy cả khi route cache bật và tắt.
- Ma trận khách chưa đăng nhập/khách hàng: 43 đường dẫn đại diện, gồm 18 URL quản trị `.php`, với GET, HEAD, POST, PUT, PATCH, DELETE, OPTIONS; không có thao tác quản trị được thực thi. Có kiểm thử giả role qua đăng ký, sửa tài khoản, session và thu hồi vai trò ngay trong phiên.
- CRUD sản phẩm, bốn upload, nhóm, tài khoản; danh sách liên hệ/đơn/món đã đặt, xóa riêng theo nghiệp vụ cũ; đăng ký/đăng nhập/đăng xuất; tìm/lọc; giỏ hàng; đặt/hủy đơn; chống xem/hủy đơn người khác; đơn nhập trùng tên; CSRF thật.
- `node work/ui-audit.cjs`: **97 kiểm tra trình duyệt đạt**; Chrome thực, viewport 1440, 768, 390, 360 px; thao tác đăng ký, đăng nhập/đăng xuất, 403 và request giả mạo, tìm/lọc/reload/reset, bốn ảnh, số lượng, giỏ, tổng 123.000đ cho 3 phần giá 41 nghìn, đặt/hủy, liên hệ, CRUD quản trị, tìm trong bảng, kiểm tra tràn ngang/nhãn/ảnh và chụp các màn hình. Kết quả: `ui-results.json`.
- `node work/ui-accessibility.cjs`: **8 kiểm tra tương tác đạt**, **5 cặp tương phản đạt 4,5:1 trở lên**. Kiểm tra skip link, menu bằng bàn phím và Escape trả focus, lỗi server tiếng Việt gắn với trường và đưa focus đến thông báo, trường quản trị không bị che, bảng mobile cuộn được, reduced motion. Kết quả: `accessibility-results.json`.
- Chrome DevTools MCP: xem render và accessibility tree, kiểm tra focus trực tiếp, console quản trị không có error/issue tại thời điểm kiểm tra.
- Lighthouse snapshot: Accessibility **100** trên trang chủ mobile, thực đơn đã lọc mobile, quản trị danh sách desktop và form mobile. Thực đơn sau sửa accessible name có 0 audit lỗi. Quản trị có SEO 83 do thiếu meta description; đây là trang cần đăng nhập, không dùng số SEO để kết luận phân quyền hoặc bảo mật. Báo cáo JSON được lưu trong thư mục này.
- Đo LCP Chrome trace: desktop local không throttle trước dẫn xuất **280 ms**; mobile Slow 4G/CPU 4× trước dẫn xuất **2.550 ms**, sau dẫn xuất **2.496 ms**, lượt cuối **2.232 ms**, CLS hiển thị **0,00**. Lượt cuối: TTFB 567 ms, chờ tải 91 ms, tải ảnh 1.172 ms, chờ render 401 ms. Đây là các mẫu đo lab riêng lẻ, có dao động; chưa có dữ liệu người dùng thật. `lcp-mobile-final.txt` lưu kết quả cuối.
- Impeccable detector: **0 primary finding**, 26 advisory về token/mức chữ phụ chưa khai báo hết; `design-detector.json`. Review độc lập sau recapture: **ship ở phạm vi đã review**, ba phát hiện đã giải quyết.

Ảnh ở `docs/screenshots`: desktop/mobile/tablet, cả giỏ và đơn có dữ liệu, form lỗi, 403, 404, sáu màn quản trị và form sản phẩm. Ảnh dài được chụp sau khi tải/giải mã đủ ảnh; có thêm ảnh viewport focus và bảng cuộn. Tài khoản trong ảnh là tài khoản thử đã dọn, không phải tài khoản bàn giao.

## Bảo toàn và giới hạn

Baseline đầu phiên có 10 sản phẩm trong `sanpham1`, 7 nhóm, 3 tài khoản, 3 bill, 26 dòng cart, 1 liên hệ và 1 liên kết sở hữu. Đối chiếu nội dung các bảng nghiệp vụ sau thay đổi khớp baseline, bỏ qua cột mới `role`. Chi tiết trong `data-verification.json`. Không đổi đơn vị: `dongiamoi`, `bill.total`, `cart.dongia` tính bằng nghìn đồng; `cart.thanhtien` bằng đồng.

Đã đối chiếu **6.303 file** của `D:\Website\FootFast` với manifest có sẵn: không đổi, không thêm hoặc thiếu file. Chỉ đọc để đối chiếu. Mọi kết nối ghi của công việc này dùng server datadir trong V2 và database `foodfast_v2` hoặc `foodfast_v2_test`. Không kết nối ghi database cũ. Chưa có baseline/live database website cũ để so sánh nội dung trực tiếp; không khẳng định SQL nhập là dữ liệu mới nhất website đang chạy.

Dữ liệu cũ có mô tả cupcake/cây trồng trong một số món; được giữ nguyên theo yêu cầu, không tự viết lại. Tin tức hiện là danh sách thông tin món như nghiệp vụ có sẵn, không bịa bài mới. Không bổ sung quy trình trạng thái đơn/thanh toán mới. Chưa kiểm thử trên điện thoại vật lý, trình đọc màn hình chuyên dụng, Safari/Firefox, máy chủ thật hoặc tải đồng thời lớn. Các kết quả đạt không phải cam kết không còn lỗi.

## Chạy lại kiểm thử giao diện

`foodfast_v2_test` phải tách biệt với dữ liệu bàn giao. `.env.testing` và `.env.ui` là cấu hình local được gitignore; `.env.ui` dùng `APP_ENV=local` để browser vẫn chạy CSRF bình thường, database test và cookie riêng. Các script fixture từ chối chạy nếu database không phải `foodfast_v2_test`.

1. Chạy `php work/prepare-tests.php`, rồi `php artisan migrate --env=testing --force` và `php artisan test`.
2. Tạo `.env.ui` từ `.env.testing` nếu chưa có; đặt `APP_ENV=local`, `APP_URL=http://127.0.0.1:8013`, `SESSION_DRIVER=file`, cookie riêng.
3. Chạy `php work/ui-fixtures.php` để tạo hai tài khoản thử với mật khẩu ngẫu nhiên; không dùng trên database bàn giao.
4. Chạy server thử: `php artisan serve --env=ui --host=127.0.0.1 --port=8013 --no-reload`.
5. Chạy `node work/ui-audit.cjs` và `node work/ui-accessibility.cjs`. Script dùng Playwright đã có trong Codex runtime trên máy này; nếu chuyển máy cần cung cấp môi trường Playwright tương ứng, đường dẫn module nằm đầu script.
6. Luôn chạy `php work/ui-fixtures.php --cleanup` khi xong. Script chỉ dọn tài khoản, liên hệ, đơn, nhóm, món và upload do bộ thử UI tạo ra trong database test. Mật khẩu thử cũng được xóa.

Không triển khai lên máy chủ thật, không thay website cũ.
