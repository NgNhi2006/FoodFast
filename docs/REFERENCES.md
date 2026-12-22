# Khảo sát và áp dụng tham khảo

Đã mở trực tiếp bằng Chrome DevTools MCP các trang dưới đây, đọc nội dung đã render và kiểm tra ở desktop cùng viewport điện thoại 390×844 trước khi dựng giao diện. Đã khảo sát thêm trang kết quả và panel lọc Airbnb trong lượt kiểm chứng. Không lấy ảnh, logo, nội dung bán hàng hoặc sao chép bố cục nguyên trang của nguồn vào FoodFast.

| Nguồn | Quan sát cụ thể | Áp dụng cho FoodFast |
|---|---|---|
| [Apple Việt Nam](https://www.apple.com/vn/) | Ảnh lớn đi cùng tiêu đề và hành động ngắn; menu thu gọn trên mobile. Browser ghi nhận các chuyển động menu 240 ms. | Giữ món và hành động chọn món là trọng tâm, phản hồi hover/nhấn ngắn. Không dùng hoạt cảnh khóa cuộn; có reduced motion. |
| [Pentagram](https://www.pentagram.com/) | Nội dung xếp theo ảnh tác phẩm và chú thích, xen vùng ảnh lớn với danh sách; mobile thay nhịp ảnh/chữ và menu thu gọn. | Ảnh món dẫn đầu, tên/giá sát ảnh, thay đổi quy mô giữa phần mở đầu và lưới thực đơn; trang tin dùng nhịp ảnh–tiêu đề–mô tả thực tế. |
| [MUJI EU](https://www.muji.eu/) | Điều hướng nhóm sản phẩm rõ, thanh tìm kiếm dễ thấy; ảnh và giá có thứ bậc, bề mặt ít trang trí. Mobile có menu và tìm kiếm thu gọn. | Nền sáng, nét phân cách nhẹ, chữ dễ đọc, dùng một họ font. Giữ trường và nút rõ trên mọi form; không thêm badge quảng cáo. |
| [Airbnb Việt Nam](https://www.airbnb.com.vn/) | Tóm tắt điều kiện trong thanh tìm kiếm; kết quả có số lượng, chip lọc, ảnh và điều khiển; mobile gom điều kiện vào một nút tìm, có panel lọc. Trang kết quả lưu điều kiện trong URL. | Chỉ lọc theo nhóm có dữ liệu và từ khóa; hiển thị số món, trạng thái chọn, xóa riêng/xóa hết và URL tái tạo điều kiện. Không thêm lọc đánh giá/ưu đãi hoặc tiêu chí không có dữ liệu. |
| [Framer](https://www.framer.com/) | Phần giới thiệu ngắn gắn với hành động; trình bày minh họa tương tác theo từng khối; mobile rút gọn khối minh họa và điều hướng. Browser ghi nhận animation đang chạy ở landing. | Phản hồi trên đối tượng vừa thao tác: nút gửi có loading/disabled, số lượng có giới hạn, ảnh nhỏ thay ảnh lớn. Quản trị dùng hiệu ứng tối thiểu để thao tác chính xác. |

Các trang đã truy cập được. Lần mở đầu MUJI/Airbnb/Framer có timeout; mở lại thành công. MUJI có popup cookie/đăng ký che một phần màn hình mobile và lỗi script bên thứ ba; Framer có lỗi đăng nhập bên thứ ba 401 trong widget. Khảo sát giới hạn ở nội dung public và các tương tác không cần tài khoản; không giả định đã kiểm tra phần yêu cầu đăng nhập của các nguồn.

Hệ thống thống nhất là thực đơn ảnh FoodFast với cam thương hiệu, chữ nâu đậm, nền trắng/đào nhạt, Familjen Grotesk local, khoảng cách theo nhóm tác vụ và cùng bộ nút/form ở cửa hàng lẫn quản trị. Chi tiết token và responsive nằm trong `../DESIGN.md`.

Sáu skill đã đọc và áp dụng: impeccable; taste-skill:design-taste-frontend; taste-skill:taste-copywriting; chrome-devtools-mcp:chrome-devtools; chrome-devtools-mcp:a11y-debugging; chrome-devtools-mcp:debug-optimize-lcp. Các script direction của Taste được chạy để khảo sát cách dùng ảnh hai phía; font và nội dung thực tế được giữ theo nhận diện FoodFast. Impeccable có review độc lập, sửa và recapture, rồi verdict ship ở phạm vi đã review. Phân quyền được triển khai/kiểm thử riêng ở backend.
