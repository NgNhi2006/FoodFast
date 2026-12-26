# Bếp Sớm — FoodFast V2

Website đặt món cho cửa hàng bánh, đồ ăn sáng và đồ uống, xây dựng bằng **Laravel 13, Blade và MariaDB**. Khách hàng có thể xem thực đơn, tìm món, đặt hàng và theo dõi đơn. Khu quản trị hỗ trợ quản lý món, đơn hàng, khách hàng và hoạt động cửa hàng.

## Giao diện

![Trang chủ Bếp Sớm](docs/banner-options/selected-05/home-1440.png)

<details>
<summary>Xem thêm thực đơn và màn hình quản lý bếp</summary>

![Thực đơn](docs/typography-v2/thuc-don-1440.png)

![Màn hình bếp — dữ liệu minh họa](docs/operations/kitchen-1440.png)

</details>

## Yêu cầu

- PHP **8.4.1+**, Composer 2 và extension PDO MySQL.
- Node.js **20.19.x+ thuộc nhánh 20 hoặc 22.12+**, npm.
- MariaDB, một database riêng cho dự án.

## Cài đặt và build

Mở terminal tại thư mục dự án:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Tạo database trống tên `foodfast_v2` trong MariaDB, rồi sửa kết nối trong `.env`:

```dotenv
APP_URL=http://127.0.0.1:8012
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=foodfast_v2
DB_USERNAME=root
DB_PASSWORD=
```

Đổi cổng, tên đăng nhập và mật khẩu theo MariaDB trên máy của bạn. Nếu đã có `.env`, giữ cấu hình và khóa hiện có.

```powershell
php artisan config:clear
php artisan migrate
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8012
```

- Website: **http://127.0.0.1:8012**
- Quản trị: **http://127.0.0.1:8012/quan-tri**

Khi sửa giao diện, chạy `npm run dev` ở terminal thứ hai để cập nhật tài nguyên tự động.

## Dữ liệu và tài khoản

Bản cài mới chỉ có cấu trúc database, chưa có món và tài khoản như ảnh. Cấu hình SMTP trong `.env` để đăng ký và nhận mã xác nhận email; xem [hướng dẫn email](docs/GMAIL-SMTP.md).

Sau khi đăng ký, cấp quyền quản trị cho tài khoản của bạn:

```powershell
php artisan foodfast:grant-admin ten_dang_nhap
```

Vào khu quản trị để thêm danh mục, món và cấu hình cửa hàng. Nếu có bản SQL bàn giao, xem [hướng dẫn nhập dữ liệu](docs/MIGRATION.md).

Máy Windows đã được cấu hình sẵn có thể mở `Start-FoodFastV2.cmd` để khởi động nhanh.

## Bổ sung thực đơn và cấu hình chuyển khoản

Sau khi nhập dữ liệu gốc Bếp Sớm có 6 nhóm món (91001 đến 91006) và chạy migration, dùng lệnh sau để thêm 30 món mẫu.

```sh
php artisan db:seed --class=BepSomMenuSeeder
```

Lệnh bỏ qua món đã có cùng mã hoặc tên. Ảnh minh họa do AI tạo nằm trong `public/upload/bep-som-25.webp` đến `bep-som-54.webp`. Giá, thành phần và khẩu phần là dữ liệu mẫu, cần được chủ quán kiểm tra trước khi mở bán.

Giỏ hàng mặc định chuyển khoản trước. Điền cả ba giá trị trong `.env` để khách xem thông tin nhận tiền ngay sau khi tạo đơn.

```dotenv
STORE_BANK_NAME=""
STORE_BANK_ACCOUNT=""
STORE_BANK_HOLDER=""
```

Nếu thiếu thông tin, khách được hướng dẫn liên hệ cửa hàng. Cửa hàng kiểm tra tiền về theo nội dung BS kèm số đơn, sau đó ghi nhận trên chi tiết đơn. Website chưa tự kết nối ngân hàng. Có thể chọn COD trong giỏ hàng.
