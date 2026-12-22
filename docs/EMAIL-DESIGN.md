# Email xác nhận FoodFast

Đã thiết kế lại và đồng bộ email đăng ký, email quên mật khẩu bằng layout HTML chung và bản chữ thuần dự phòng. Giữ nguyên mã/token, thời hạn, giới hạn thử, thao tác gửi lại và luồng xác nhận.

Thiết kế mới: đầu thư mảnh với chữ FoodFast cam, nền thư trắng, khoảng cách thoáng và tiêu đề tác vụ rõ. Đăng ký dùng khối mã nâu đậm; quên mật khẩu dùng một nút cam **Đặt lại mật khẩu**. Không dùng tài sản hoặc nhận diện ngân hàng. Mã là một nút văn bản liền 6 số, giãn bằng CSS `letter-spacing` nên không chèn khoảng trắng khi chọn. Có hướng dẫn chọn/nhấn giữ để sao chép.

Nút đặt lại và đường dẫn dự phòng dùng đúng cùng URL chứa token do backend tạo. Bản text/plain xuất URL nguyên vẹn, không mã hóa dấu `&` thành HTML entity. Blade vẫn escape URL trong HTML. Liên kết có hiệu lực 30 phút, một lần dùng; thông báo quên mật khẩu vẫn không tiết lộ tài khoản có tồn tại.

Không có nút Copy bằng JavaScript trong email. Việc sao chép dùng chức năng chọn chữ của ứng dụng thư; các nút tự nhận diện OTP của Gmail/hệ điều hành tùy thiết bị, không do FoodFast bảo đảm. Gmail lọc HTML/CSS và khả năng hiển thị thay đổi theo client; mẫu dùng bảng và inline styles theo [tài liệu Gmail](https://developers.google.com/workspace/gmail/design/css).

Kiểm chứng:

- `php artisan test --log-junit docs/email-redesign-tests.xml`: **56 bài, 1.457 assertions đạt** trên `foodfast_v2_test`, gồm hai bài mới kiểm tra URL thực trong nút/bản dự phòng/bản text, lỗi SMTP và thu hồi token. Không lưu token rõ trong báo cáo.
- Chạy `php work/email-design-preview.php` và thêm `--reset` để dựng hai mẫu, rồi `node work/email-redesign-review.cjs`: **6 render đạt** ở 1440/390/320px, không tràn ngang; mã chọn đúng 6 số, nút tối thiểu 44px, fallback trùng URL. Không thay đổi clipboard người dùng. Ảnh `docs/security-screenshots/email-v2-{code,reset}-{1440,390,320}.png` là render local từ Blade với mã/URL minh họa đã gắn nhãn.
- Gmail SMTP đã chấp nhận mẫu đăng ký mới tới `tniw.dev@gmail.com`, tiêu đề **FoodFast - Mẫu email xác nhận mới**; mẫu không tạo tài khoản/token.
- Thư **Đặt lại mật khẩu FoodFast** được gửi thật từ form quên mật khẩu cho tài khoản thử trong database riêng `foodfast_v2_test`. **9 kiểm tra trình duyệt đạt**, gồm bấm nút trong chính HTML thư được gửi, đổi mật khẩu, đăng nhập bằng mật khẩu mới, chặn mật khẩu cũ, thu hồi phiên và không dùng lại liên kết. Đã xóa tài khoản/token/file riêng và dừng server thử; liên kết trong thư thử vì vậy không còn dùng được. Không có mật khẩu tài khoản thật bị đổi.
- Chưa trực tiếp kiểm tra render bên trong hộp thư Gmail/Outlook của người nhận ở lần thiết kế lại này. Browser render không bảo đảm mọi client email hiển thị giống hệt. Không migration, không thay dữ liệu nghiệp vụ V2; đối chiếu baseline vẫn khớp. Không truy cập hoặc sửa web cũ.

Xem hai mẫu tại `docs/email-preview.html` và `docs/email-reset-preview.html`. Mã/URL trong bản mẫu chỉ minh họa.

Finish review độc lập bằng reviewer của Impeccable: `ship` trong phạm vi mẫu email đã review. Sáu ảnh render đạt về bố cục, typography, nhận diện, nút reset, mã liền và responsive. Finding duy nhất là mô tả DESIGN.md còn theo mẫu cũ; đã cập nhật và reviewer chấm resolved. Review này không xác nhận hiển thị bên trong mọi ứng dụng nhận thư.
