# FoodFast: mở rộng thực đơn và trang chủ giới thiệu

## Phạm vi đã hoàn thành

- Giữ nguyên gam kem, xanh trầm, cam đất và font Familjen Grotesk; chỉ sửa FoodFastV2.
- Giữ sáu mã món và giá hiện có, bổ sung 18 món, chia thành **24 món / 6 loại / 4 món mỗi loại**: Bánh mặn, Bánh bơ, Bánh ngọt, Bánh kem, Đồ uống, Món nhẹ.
- Giá và mô tả mới do trợ lý lựa chọn theo ủy quyền của chủ website, không phải bảng giá hoặc công thức đã xác minh của Magnolia Bakery.
- Logo mới: biểu tượng f/khuôn bánh một màu dạng SVG, chữ FoodFast có thể chọn dưới dạng văn bản; dùng ở header, footer và quản trị. Favicon có màu cho nền sáng/tối, được xem ở 16/32px. Tệp nguồn: `public/brand/mark.svg`, `public/brand/favicon.svg`, `resources/views/partials/brand.blade.php`.
- Thay hẳn banner hai món kèm giá và trang chủ liệt kê toàn bộ menu. Trang chủ mới gồm tám phần: mở đầu thương hiệu và ảnh lớn, giới thiệu FoodFast, khám phá sáu loại, bốn món gợi ý, đồ uống, hướng dẫn đặt món, câu hỏi thường gặp và liên hệ. Trang Giới thiệu được chỉnh đồng bộ.

## Nguồn tham khảo và ảnh

Đã mở [Magnolia Bakery](https://www.magnoliabakery.com/) bằng trình duyệt ở desktop và mobile, xem phần ảnh mở đầu, các đường dẫn đặt món và phần giới thiệu thương hiệu. Áp dụng quan hệ giữa giới thiệu, ảnh và điều hướng; không sao chép logo, ảnh, nội dung, lịch sử, chương trình thưởng, catering hay hình thức giao hàng của họ. Trang tham khảo có một số lỗi JavaScript trong buổi xem; không tuyên bố đã kiểm thử nghiệp vụ của website đó.

Ba bộ ảnh món và ảnh bàn bánh được tạo mới bằng công cụ sinh ảnh cho FoodFast, không lấy từ Magnolia. Tổng 18 ảnh món mới nằm trong ba atlas 3×2; mỗi món có bốn khung toàn/cận cảnh từ cùng một hình, không phải bốn ảnh chụp khác nhau. Sáu ảnh minh họa trước đây được giữ lại. Logo SVG là bản dựng phẳng từ concept tạo mới, không dùng logo có sẵn của một thương hiệu khác.

PNG gốc và prompt được lưu tại `storage/app/security/design-assets/`, ngoài webroot. Bản gốc do công cụ tạo ra ở thư mục generated_images được giữ nguyên; bản trong V2 là bản sao. PNG được xuất WebP chất lượng 88, giữ nội dung và kích thước; nguồn/hash/dung lượng tại `docs/bakery-assets.json`. Banner WebP khoảng 375KB, mỗi atlas mới khoảng 311–360KB. Các ảnh tương thích trường upload là hardlink hoặc bản sao; giao diện dùng chung URL atlas để tránh tải lại từng bản.

Nhãn **Ảnh minh họa** hiển thị trên banner cả desktop/mobile. Các khung ảnh minh họa được nhận diện ở thực đơn, chi tiết và giỏ hàng có ghi chú chung; gallery nói rõ các khung xem lấy từ một ảnh. Ảnh upload thông thường không tự động bị gắn nhãn AI.

## Dữ liệu được bảo toàn

- Backup mã hóa trước sửa: `storage/app/backups/foodfast-20261222-005701-8acdac51.ffbackup`.
- Thêm mới trong một transaction, không xóa sáu món hiện có. Chỉ đổi nhóm cho những món cần phân loại lại; giá/mã sáu món không bị thay đổi.
- Checksum trước/sau xác nhận nguyên vẹn các bảng đơn, dòng món, quyền sở hữu, tài khoản, liên hệ và login kế thừa. Bằng chứng: `docs/bakery-menu-live-verification.json`. Vẫn có 3 đơn, 26 dòng món lịch sử và 3 tài khoản; không đổi mật khẩu/quyền hoặc tạo admin mới.
- Giữ quy ước tiền cũ: giá sản phẩm và tổng bill theo nghìn đồng; thành tiền dòng đơn theo đồng. Không tạo giá giảm giả.
- Không migration schema, không đổi SMTP hoặc khóa ứng dụng. Không ghi vào database FootFast cũ hoặc dự án breakfast-shop.
- Đối chiếu 6.303 file FootFast cũ: không thêm, mất hay đổi file; kết quả tại `storage/app/migration/source-verification.json`.

## Kiểm thử

- Toàn bộ backend: **62 bài / 1.494 assertions đạt**, báo cáo `bakery-brand-backend-tests.xml`. Sau chỉnh ghi chú ảnh, chạy lại BrandHomepageTest và MenuRevisionTest: 6 bài / 37 assertions đạt.
- Browser trên database riêng `foodfast_v2_menu_test`: **13 kiểm tra đạt**. Có kiểm tra tám phần giới thiệu/bốn món nổi bật, 24 món/sáu nhóm, tìm kết hợp lọc và reload URL, danh sách trống, bốn khung ảnh, đổi số lượng/tổng tiền, đặt và hủy đơn của chủ đơn, khách nhận 403, admin sửa món mới và vẫn thấy đơn lịch sử, nhãn ảnh minh họa, bàn phím và reduced-motion.
- Đã xem/capture trang chủ, menu, chi tiết, giới thiệu, đăng nhập và quản trị ở 1440, 768, 390 và 320px. Phát hiện và sửa tràn ngang ở header 320px; sửa tỷ lệ ảnh đồ uống. Không dùng overflow:hidden toàn trang để che lỗi.
- Lighthouse trang chủ mobile: Accessibility 100, Best Practices 100, SEO 100; 0 audit lỗi trong `bakery-home-lighthouse-mobile.json`. Đây không phải kiểm toán thủ công toàn website.
- Chrome performance trace lạnh local, không throttle CPU/mạng: LCP **215ms desktop / 250ms mobile**, CLS 0. Chi tiết tại `bakery-home-performance.json`. Không có dữ liệu người dùng Internet và không cam kết các kết quả này trên mạng thật.
- Finish review độc lập của Impeccable: `ship` trong phạm vi hai finding đã chấm resolved: nhãn ảnh minh họa nhìn thấy trên mobile/bề mặt đặt món, và tài liệu hệ thống thiết kế đã theo đúng bản dựng. Không tuyên bố hệ thống không còn lỗi.

Ảnh kiểm thử: `docs/security-screenshots/bakery-*.png`. Ảnh `bakery-live-home-{1440,390}.png` và `bakery-live-catalog-{1440,390}.png` chụp bản V2 bàn giao với khách chưa đăng nhập. Đây là ảnh render local, không phải tài sản từ website tham khảo.

## Chạy dự án và chạy lại kiểm thử

Mở `Start-FoodFastV2.cmd`. Trang chủ `http://127.0.0.1:8012`, thực đơn `/thuc-don`, quản trị `/quan-tri` với tài khoản admin hiện có. Không cần import SQL hay migrate lại.

Backend: `php artisan test --log-junit docs/bakery-brand-backend-tests.xml`, dùng database `foodfast_v2_test` đã migrate.

Browser: chuẩn bị `.env.menu` từ `.env.ui` với database `foodfast_v2_menu_test`; tạo fixture bằng `work/menu-test-fixtures.php`, nạp baseline sáu món với `work/replace-morning-menu.php --test --apply`, thêm 18 món bằng `work/expand-bakery-menu.php --test --apply`. Chạy server loopback 8013 với `work/menu-test-router.php`, rồi `node work/bakery-brand-ui.cjs`. Kết thúc: dừng server thử, chạy fixture `--cleanup`, xóa `.env.menu`. Lượt bàn giao này đã dọn toàn bộ database/tài khoản/đơn/phiên và bí mật thử; V2 8012 tiếp tục chạy.

`work/expand-bakery-menu.php --apply` là công cụ nhập một lần, chỉ chấp nhận baseline sáu món đã định danh. Không phải lệnh khởi động và không chạy lại trên danh mục đã sửa. Bản này chỉ chạy local, chưa triển khai Internet hoặc thay web cũ.
