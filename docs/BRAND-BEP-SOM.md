# Nhận diện Bếp Sớm

Chủ quán đã duyệt **mẫu 03**: chữ serif mềm xếp hai dòng, màu nâu cacao và nét bình minh màu đất nung. Tên hiển thị thống nhất là **Bếp Sớm**.

## Tài sản được triển khai

- `public/brand/bep-som-logo.svg`: logo vector nền trong suốt, hai màu, khoảng 39 KB. Đặt ở đầu trang, chân trang và thanh quản trị; bản chân trang dùng một màu sáng.
- `public/brand/mark.svg` và `public/brand/favicon-bep-som.svg`: chữ B lấy từ chính hình chữ đã duyệt, dùng cho biểu tượng nhỏ và tab trình duyệt. Favicon tự đổi màu theo nền sáng/tối.
- `public/brand/bep-som-logo.png`: bản PNG nhỏ cho email, nhúng bằng CID để không phụ thuộc URL ảnh từ máy chủ cục bộ.
- `docs/branding/bep-som-approved-proposal-03.png`: bản duyệt gốc do Imagegen tạo.
- `docs/branding/bep-som-extracted-source.png`: bản tách nền do Imagegen tạo, giữ hình chữ và dấu tiếng Việt của mẫu đã duyệt. Logo SVG được trace từ bản này và chuẩn hóa màu đặc; script ở `work/build-bep-som-logo.py`.

Tên mới áp dụng cho nội dung cửa hàng, trang tài khoản, tiêu đề và mô tả trang, nhãn hỗ trợ truy cập, quản trị, email HTML/văn bản, tiêu đề email, tên ứng dụng và tên người gửi email trong các cấu hình môi trường. Cookie phiên và prefix cache/Redis giữ định danh kỹ thuật cũ; thư mục, cơ sở dữ liệu và dữ liệu nghiệp vụ không đổi tên.

Logo đã được duyệt nên không thay bằng kiểu chữ khác hoặc thêm biểu tượng cạnh chữ. Chữ giao diện còn lại giữ Familjen Grotesk và bảng màu kem/xanh rừng hiện tại.

Kiểm tra: `npm run build`, `php artisan view:cache` và `php artisan test --filter=RegistrationVerificationTest` đều thành công; 7 bài kiểm tra, 120 assertions. Email kiểm tra dùng transport array, không gửi thư ra ngoài. Đã kiểm tra logo và tên hiển thị ở kích thước máy tính/điện thoại; bằng chứng chụp màn hình lưu trong `.impeccable/review/bep-som-brand/`.
