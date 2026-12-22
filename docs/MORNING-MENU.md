# Thực đơn và bảng màu ấm FoodFast V2

Chủ website yêu cầu thay toàn bộ món cũ trong V2, tự chọn món/giá mới và tham khảo `D:/Website/breakfast-shop`. Chỉ đọc dự án tham khảo; không khởi động hoặc sửa dự án đó. Website tham khảo cổng 8080 không chạy khi khảo sát, nên đối chiếu bằng mã nguồn CSS, cấu hình món và ảnh tại máy; không tuyên bố đã khảo sát bản render của Bếp Sớm.

## Kết quả bàn giao

- Thực đơn: `http://127.0.0.1:8012/thuc-don`.
- Thay 10 sản phẩm và 7 nhóm cũ bằng 6 món trong 3 loại, theo ủy quyền rõ của chủ website. Không phải đồng bộ dữ liệu kinh doanh mới nhất của một website khác.
- Màu kem và trắng ấm, xanh trầm, nút cam đất; giữ logo FoodFast và font local. Áp dụng đồng bộ trang khách và quản trị.
- Header có danh mục thực đơn; trang thực đơn có danh sách loại ở desktop và select native có nút Xem món trên điện thoại. Các món được nhóm theo loại. Tìm kiếm, bộ lọc, số kết quả, bỏ điều kiện và trạng thái trống dùng dữ liệu thật; điều kiện lưu trong URL.

| Loại | Món | Giá khởi tạo |
| --- | --- | ---: |
| Bánh mặn | Bánh mì trứng | 35.000đ |
| Bánh mặn | Bánh ngàn lớp phô mai | 45.000đ |
| Bánh ngọt | Croissant bơ | 32.000đ |
| Bánh ngọt | Bánh cuộn quế | 38.000đ |
| Bánh ngọt | Toast dâu | 39.000đ |
| Đồ uống | Cà phê sữa đá | 29.000đ |

Món, mô tả và giá khởi tạo do trợ lý lựa chọn theo ủy quyền, không phải giá đã xác minh của Bếp Sớm. Giá cũ bằng giá mới, không tạo giảm giá giả. Database vẫn lưu giá món/bill theo nghìn đồng, thành tiền dòng đơn theo đồng.

## Ảnh

Ảnh minh họa lấy từ tệp chủ website cung cấp trong dự án tham khảo: `D:/Website/breakfast-shop/resources/images/shop/products.webp`. Giữ nguyên byte khi sao chép; hash nguồn lưu trong `morning-menu-live-verification.json`. Sáu ô của atlas lần lượt là croissant, bánh mì trứng, bánh quế, bánh phô mai, toast dâu và cà phê. CSS chỉ trình bày từng ô, không chỉnh sửa pixel ảnh nguồn. Bốn khung gallery là toàn món và các vùng cận cảnh từ một ảnh, không phải bốn góc chụp độc lập. Các tên file tương thích 4 trường ảnh vẫn tồn tại; URL hiển thị dùng chung một atlas 250.724 byte để không tải lặp 24 tệp. Upload ảnh mới thông thường vẫn hiển thị như trước.

Không xóa ảnh món cũ vì các dòng đơn lịch sử có thể còn dùng. Ảnh chụp giao diện trong `docs/security-screenshots/morning-*.png` có nguồn từ render local V2 trong kiểm thử; `morning-live-*.png` là trang đang chạy với khách chưa đăng nhập.

## Bảo toàn dữ liệu

- Backup mã hóa trước thay: `storage/app/backups/foodfast-20261222-003018-6dee2f89.ffbackup`. Catalog cũ còn có archive JSON trong `storage/app/security/catalog-before-live-*.json`, ngoài webroot.
- Thay danh mục bằng một transaction, không thêm endpoint web để reset menu. Công cụ nội bộ chỉ chấp nhận đúng database V2 hoặc database thử đã định danh; ghi nhật ký hệ thống, không giả lập đăng nhập admin.
- Kiểm tra checksum trước/sau xác nhận nguyên vẹn: **3 đơn, 26 dòng món đã đặt**, quyền sở hữu đơn, **3 tài khoản**, liên hệ và bảng login kế thừa. Admin duy nhất vẫn là tài khoản đã được xác nhận trước đó. Không đổi mật khẩu, khóa tài khoản hoặc cấp quyền mới.
- `morning-menu-live-verification.json` là bằng chứng bảo toàn cho lần thay này. Các baseline trước đây có chứa danh mục cũ không còn là baseline cho sản phẩm/nhóm mới; không ghi đè chúng để giả vờ danh mục không thay đổi.
- Giỏ cũ có món đã bị xóa không được tạo đơn mới; người dùng được yêu cầu xóa món không còn bán. Lịch sử đơn đã đặt vẫn giữ tên/giá/ảnh snapshot.
- Đã so hash 6.303 file FootFast cũ: không đổi, không mất, không thêm; kết quả tại `storage/app/migration/source-verification.json`. Không ghi database cũ; V2 vẫn bị ràng buộc server 3307 và datadir trong V2.

## Kiểm thử và review

- **59 bài backend / 1.471 assertions đạt**, `docs/morning-menu-backend-tests.xml`. Sau chỉnh thứ tự nhóm, chạy lại riêng MenuRevisionTest: 3 bài / 14 assertions đạt.
- **12 kiểm tra browser đạt** trên `foodfast_v2_menu_test`: danh mục/tìm kết hợp/reload/trống, menu bằng bàn phím, bốn khung ảnh có kích thước bấm tối thiểu 44px, giỏ/tổng tiền/đặt/hủy đơn, khách bị 403, admin thấy món mới và đơn lịch sử. Đã xem render khách, login, tin tức và quản trị ở 1440, 768, 390px. Đường dẫn loại món trong breadcrumb được kiểm tra và recapture sau review.
- Lighthouse trang thực đơn mobile: Accessibility 100, Best Practices 100, SEO 100; 0 audit lỗi trong báo cáo `morning-menu-lighthouse-mobile.json`. Không coi điểm này là audit thủ công toàn website.
- Chrome Performance trace trang thực đơn: LCP 217ms, CLS 0; TTFB 30ms, load delay 112ms, load duration 4ms, render delay 72ms, không throttle CPU/mạng. Các mẫu lạnh local trang chủ cuối lượt: 248ms desktop / 208ms mobile. Không có số liệu người dùng Internet; không cam kết tốc độ trên mạng thật. Không tối ưu thêm vì số đo chưa thể hiện vấn đề cần xử lý.
- Finish reviewer độc lập của Impeccable: `ship` trong phạm vi ba finding đã chấm resolved: nguồn seed cũ, tài liệu palette/navigation và chuyển category từ trên tiêu đề vào breadcrumb. Không có yêu cầu tính năng mới được thêm từ review.
- Đã dừng server thử 8013, xóa database `foodfast_v2_menu_test`, tài khoản/đơn/phiên thử và `.env.menu`. Không xóa database backend thử sẵn có `foodfast_v2_test`. V2 bàn giao vẫn chạy 8012.

## Chạy và quản lý tiếp

Mở `Start-FoodFastV2.cmd`. Sửa món/giá/nhóm/ảnh bằng `/quan-tri` với tài khoản admin hiện có. Không cần migrate hoặc import SQL lại. `work/replace-morning-menu.php --apply` là công cụ thay toàn bộ danh mục dùng một lần, không phải lệnh khởi động và không nên chạy lại khi đã nhập dữ liệu mới.

Không thay thế hoặc triển khai lên website cũ. Không cam kết hệ thống không còn lỗi.
