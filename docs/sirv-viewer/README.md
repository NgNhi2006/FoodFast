# Vùng xem theo mẫu Sirv

Tham chiếu: ảnh màn hình chủ quán gửi từ Sirv Egg Chair. URL tài khoản Sirv không cung cấp nội dung preview cho trình đọc web; không truy cập hoặc thay đổi tài khoản Sirv của chủ quán.

Impeccable: vùng xem phủ toàn cửa sổ trình duyệt, nền trắng, chỉ nút X ở góc trên phải. Bỏ khung hộp, tiêu đề lớn, tab chế độ và các thanh điều khiển khỏi phần nhìn thấy. Giữ nhãn trợ năng, phím mũi tên, +/- và Esc. Khóa cuộn trang khi mở và khôi phục khi đóng. Giữ chuột/kéo cảm ứng để xoay, cuộn chuột hoặc nhấp đúp để zoom; kéo khi zoom để xem chi tiết.

Imagegen: tách nền màu đào khỏi bốn atlas2x2 của bánh mì trứng FF-MORNING-02, yêu cầu giữ nguyên góc, vị trí, kích thước và nhân bánh. Các PNG tách nền nguồn được lưu cùng thư mục; xuất16 frame WebP RGBA tại public/media/products/02/spin-clean. Gallery trên trang giữ ảnh màu; chỉ vùng xoay dùng bản nền trong suốt. assets.json ghi kích thước và dải alpha.

Chrome DevTools/Playwright: work/review-sirv-viewer.cjs đã kiểm tra viewport1440 và390, toàn màn hình, kéo chuột/kéo cảm ứng, chỉ một frame hiển thị, wheel zoom, Esc, trả focus, không tràn ngang và không lỗi JavaScript. Ảnh chụp và checks.json nằm cùng thư mục.

Giới hạn:16 góc do AI tạo vẫn có sai khác hình dáng giữa các góc, chưa đạt tính nhất quán vật thể của bộ ảnh bàn xoay chụp thật hoặc render từ cùng mô hình3D. Bản này không tích hợp dịch vụ Sirv và không tuyên bố đạt độ liền mạch của mẫu ghế. Các món khác dùng bố cục xem chung nhưng chưa được tách nền lại trong lần sửa này.
