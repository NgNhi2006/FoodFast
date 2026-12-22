# Bàn giao FoodFast V2

Đợt bảo mật tài khoản mới nhất: [SECURITY-HARDENING.md](SECURITY-HARDENING.md).

**Cập nhật phân quyền và giao diện mới nhất:** xem [REVISION.md](REVISION.md), [khảo sát nguồn](REFERENCES.md), ảnh trong `screenshots/` và các báo cáo kiểm thử. Các số kiểm thử bên dưới mô tả đợt chuyển ban đầu; đợt sửa hiện tại đạt 29 bài backend/1.128 assertion, 97 kiểm tra trình duyệt và 8 kiểm tra tương tác tiếp cận.

Bản Laravel chạy riêng tại `D:\Website\FoodFastV2`. Website: http://127.0.0.1:8012. Quản trị: http://127.0.0.1:8012/quan-tri.

## Chạy trên máy hiện tại

Mở `Start-FoodFastV2.cmd`, hoặc chạy `powershell -ExecutionPolicy Bypass -File .\Start-FoodFastV2.ps1` trong thư mục dự án. Script khởi động MariaDB riêng cổng 3307 và Laravel cổng 8012, ở chế độ nền. Nếu đang chạy, script giữ nguyên tiến trình hiện có. Script kiểm tra thư mục dữ liệu của database trên cổng 3307 trước khi dùng. Không cần khởi động MySQL XAMPP cổng 3306.

PHP đang dùng: Herd PHP 8.5.13. Laravel đã cài: 13.48.0. MariaDB: 10.11.19, dùng chương trình tại `C:\xampp\mysql\bin` và dữ liệu tại `FoodFastV2\storage\app\mysql`. Không thay cấu hình XAMPP. Frontend dùng Blade, CSS và JavaScript nội bộ; không cần `npm install` hay build Vite để xem giao diện.

Đăng nhập bằng tài khoản cũ. Tài khoản tạm dùng kiểm tra giao diện đã được xóa. Không tạo tài khoản quản trị mặc định mới.

## Những chức năng đã chuyển

| Bản cũ | Laravel V2 |
|---|---|
| Trang chủ, các khối món | Trang chủ dùng ảnh và món từ dữ liệu cũ |
| fullsp.php, cat.php, timkiemsp.php | Thực đơn, lọc nhóm và tìm kiếm |
| chitiet.php, chitiet1.php | Chi tiết món, bốn ảnh, thông tin và các trường mô tả |
| login.php, dangki.php, logout.php | Đăng nhập, đăng ký, đăng xuất |
| cart.php | Thêm món, gộp số lượng, cập nhật, xóa một món/xóa tất cả |
| bill.php | Thông tin nhận hàng, tạo đơn và chi tiết đơn, thanh toán khi nhận |
| xemdonhang_dadat.php, huy_don_hang.php | Xem và hủy đơn của tài khoản |
| lienhe.php | Gửi liên hệ |
| tintuc.php | Trang thông tin món, mở chi tiết từng món |
| sanpham.php | Danh sách, thêm, sửa, xóa sản phẩm và bốn ảnh |
| sanpham_nhom.php | Danh sách, thêm, sửa, xóa nhóm |
| taikhoan.php | Danh sách, thêm, sửa, xóa tài khoản |
| lienhe1.php | Xem và xóa liên hệ |
| bill_admin.php, cart_admin.php | Hai màn hình riêng: thông tin đơn và món đã đặt; giữ thao tác xóa riêng |

Các URL `.php` chính được giữ như route Laravel. Các file PHP cũ không được thực thi bên trong V2. Các liên kết xóa cũ chuyển về danh sách; nút xóa của giao diện mới gửi POST có xác nhận. Đăng xuất dùng nút POST. Đây là các thay đổi kỹ thuật, chức năng vẫn có trên giao diện.

## Dữ liệu và tương thích

Nguồn dữ liệu là file `D:\Website\FootFast\vuthibacdk12cntt2.sql`, ghi ngày xuất 31/10/2024. Khi khảo sát không có MySQL chạy trên cổng 3306, và dữ liệu XAMPP được kiểm tra không chứa database FootFast. Do đó không thể khẳng định file xuất này là bản mới nhất của một website đang chạy ở máy chủ khác. Trước khi thay web thật, cần lấy bản xuất mới nhất từ nơi web cũ đang chạy và nhập vào một database V2 trống khác.

| Bảng | Bản ghi đã giữ |
|---|---:|
| sanpham1 | 10 |
| sanpham_nhom | 7 |
| taikhoan | 2 |
| bill | 2 |
| cart | 25 |
| lienhe | 1 |
| sanpham | 8 |
| login | 0 |

Đối chiếu cuối bằng SHA-256 trên từng tập bản ghi có sắp xếp: cả 8 bảng khớp chính xác nguồn. Database gốc không được kết nối để ghi. Tất cả 6.303 file của FootFast được đối chiếu bằng SHA-256: không có file bị thêm, sửa hoặc mất. Ảnh tại `upload` được sao chép, không tham chiếu ghi vào thư mục cũ.

Giữ quy ước giá: `sanpham1.dongiamoi`, `cart.dongia`, `bill.total` là nghìn đồng; `cart.thanhtien` là đồng. V2 lấy giá từ database, không tin giá trong form gửi từ trình duyệt.

Chỉ thay cấu trúc ở V2: mở rộng `taikhoan.matkhau` lên 255 ký tự để chứa mật khẩu băm; bổ sung `order_accounts` để gắn đơn mới với tài khoản khi họ tên người nhận khác tên đăng nhập. Tài khoản cũ đăng nhập được; mật khẩu của bản sao V2 được băm sau lần đăng nhập thành công. Không thay mật khẩu bản gốc. Bản ghi sản phẩm, mô tả và ảnh cũ không được viết lại để làm đẹp nội dung.

Bản cũ không có trường vai trò quản trị riêng. Đợt sửa hiện tại đã thêm `taikhoan.role` bằng migration V2, mặc định khách hàng. Chỉ tài khoản `admin` được chủ dự án xác nhận và cấp quyền admin. Toàn bộ route quản trị mới/cũ được bảo vệ ở backend; khách hàng nhận 403. Các cờ `enable` vẫn được lưu và sửa như cũ, không được dùng thay cho vai trò.

Đơn khách hàng được tìm qua bảng liên kết `order_accounts`; không suy luận sở hữu từ `bill.name`. Đơn nhập cũ chưa có liên kết vẫn được giữ trong quản trị. Các dòng giỏ hàng đã mồ côi trong SQL vẫn được giữ; danh sách món đã đặt lọc theo đơn tồn tại như bản cũ.

## Kiểm thử và kiểm tra giao diện

- 22 bài kiểm tra tự động, 187 xác nhận: trang công khai, URL cũ, lọc/tìm món, đăng nhập cũ/mới, giỏ hàng, đơn hàng, hủy đơn và quyền sở hữu đơn, liên hệ, các màn hình và thao tác CRUD, bốn ảnh sản phẩm, lệnh nhập không ghi đè dữ liệu.
- Database thử nghiệm riêng: `foodfast_v2_test`, mỗi bài kiểm tra nghiệp vụ rollback transaction. Chạy `php work/prepare-tests.php` trên máy này nếu cần tạo lần đầu, sau đó `php artisan test`.
- Thử nhập mới hoàn chỉnh qua `foodfast:import` trên `foodfast_v2_import_check`: đủ 8 bảng và đúng số bản ghi. Lệnh từ chối database có dữ liệu nghiệp vụ sẵn.
- Thử trực tiếp Chrome ở 390×844 và 1440×900: đăng ký/đăng nhập, đổi ảnh món, tăng số lượng, tạo đơn 2 phần tổng 82.000đ, hủy đơn, tìm danh sách quản trị, hiển thị đủ các trường và bốn ảnh. Đã xóa tài khoản và đơn thử khỏi V2.
- Trang chủ, chi tiết, đơn hàng và quản trị đã kiểm tra không tràn ngang ở 390px. Bảng quản trị cuộn ngang bên trong vùng bảng.
- Laravel Pint đạt, Blade view cache và route cache tạo thành công. Trang chủ trả HTTP 200. POST không có token hoặc nguồn hợp lệ trả HTTP 419.
- Review giao diện độc lập đã xác nhận hai sửa lỗi trang chủ hoàn tất: ảnh món xuất hiện trong màn hình đầu trên điện thoại và câu footer có khoảng trắng. Verdict `ship` chỉ áp dụng hai sửa lỗi đó, không phải chứng nhận toàn bộ hệ thống.

## Khôi phục hoặc nhập vào môi trường mới

Giữ bản sao đầy đủ thư mục V2 khi MariaDB đã được dừng sạch, hoặc xuất database V2 bằng `mysqldump`. Không dùng `migrate:fresh` với dữ liệu cần giữ. Migration dữ liệu nghiệp vụ cố ý không hỗ trợ rollback xóa bảng.

Để nhập một SQL vào một database V2 mới, tạo database trống có tên `foodfast_v2` hoặc tiền tố `foodfast_v2_`, cấu hình `.env` trỏ đúng database mới rồi chạy `php artisan foodfast:import --file="đường dẫn file.sql"`. Lệnh tự chạy migration sau khi nhập; không chạy migration tạo bảng nghiệp vụ trước lệnh import. Lệnh không ghi đè bảng đã có và từ chối file SQL tự chuyển database. Kiểm tra lỗi và đối chiếu dữ liệu trước khi sử dụng.

Nếu đưa lên máy chủ, dùng document root là `FoodFastV2/public`, PHP tương thích Laravel 13, cấu hình database riêng và APP_KEY riêng. Cấu hình hiện tại dành cho xem và thử trên máy này; chưa chuyển tên miền, chưa thay bản cũ và chưa triển khai lên máy chủ.

Tài liệu Laravel: https://laravel.com/docs/13.x/installation
