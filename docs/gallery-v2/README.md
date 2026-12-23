# Xem ảnh món ăn và xoay theo chuột

Theo yêu cầu chủ quán: dùng icon thay nút chữ, bấm bất kỳ phần nào của ảnh để mở dialog với nền tối và mặc định vào chế độ xoay nếu có bộ góc. Rê chuột ngang thay đổi góc từ 0–360°, cảm ứng kéo ngang; phóng to thì kéo để xem chi tiết. Có thanh góc, bàn phím, Esc, nút đóng icon và trả focus về ảnh.

Skill: Impeccable cho thiết kế và tương tác; Imagegen cho ảnh bánh mì trứng FF-MORNING-02; Chrome DevTools cho quy trình kiểm tra trình duyệt, chạy Playwright với chuột/cảm ứng thật. Các món khác nhận thay đổi giao diện nhưng không được tạo lại ảnh trong lần sửa này.

Bỏ trộn chéo hai góc ảnh vì gây bóng đôi và làm mờ nhân bánh. Mỗi thời điểm chỉ hiển thị một frame. Tạo lại ảnh bằng Imagegen từ ảnh tham chiếu hiện có, không phải chụp hay quét vật thể thật. Bộ xoay là chuỗi góc minh họa do AI tạo, có thể thay đổi nhẹ chi tiết giữa các góc; không phải mô hình 3D liên tục. Lưu các atlas nguồn trong thư mục này để truy xuất nguồn gốc. Bốn ảnh gallery chính ở 20.webp–23.webp có kích thước 625px, thay cho ảnh cũ khoảng 314px. Ảnh xoay nạp khi mở dialog; URL có phiên bản mtime để tránh cache bản cũ.

Kiểm tra: node --check, php -l; ProductGalleryTest 3 bài đạt; work/review-gallery-v2.cjs kiểm tra ở 1440px và390px: icon, gallery, mở thẳng360, hover/drag, chỉ một frame rõ, zoom, Esc, focus, không tràn ngang và không lỗi JS. Kết quả checks.json và ảnh chụp cùng thư mục.

Bản cuối: cả 16 frame xoay 00–15 và bốn ảnh gallery20–23 của FF-MORNING-02 đều625×625px. Bốn atlas xoay2×2 được tạo riêng để tăng độ phân giải thay vì tiếp tục cắt16 ô từ một ảnh1254px. assets.json lưu nguồn và hash. Bộ ảnh do Imagegen tạo từ tham chiếu, giữ nền studio màu đào và món ăn; có thể khác nhẹ hình dáng giữa các góc. Không coi đây là scan3D chính xác.
