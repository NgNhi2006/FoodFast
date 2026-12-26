# Vận hành Bếp Sớm

Mở **http://127.0.0.1:8012/quan-tri** và dùng tài khoản quản trị hiện có. Không đổi mật khẩu hay tạo thêm tài khoản thật trong lần triển khai này. Nếu server chưa chạy, dùng `Start-FoodFastV2.ps1`.

## Một ca bán

1. **Cài đặt**: kiểm tra giờ nhận đơn, ngày nghỉ, phí giao, đơn tối thiểu và thời gian chuẩn bị. Có thể tạm dừng nhận đơn khi quá tải. Các điều kiện này được kiểm tra lại ở backend khi đặt đơn.
2. **Số lượng bán**: chọn giới hạn/không giới hạn từng món. Nhập phần chênh lệch so với số đang còn vào ô Thêm/giảm; ghi lý do nhập ca, bổ sung, hao hụt, hỏng hoặc dùng nội bộ. Đây là số phần có thể bán, không phải kho nguyên liệu.
3. **Tổng quan**: chọn thời gian; mở hàng chờ để xử lý. Hàng chờ cần tiếp nhận xem toàn cửa hàng; dải trạng thái và số tiền theo bộ lọc.

## Đơn hàng và bếp

Tìm mã/tên/điện thoại/email, lọc trạng thái/thanh toán/nhân viên/ngày. Điện thoại mở **Tìm kiếm & bộ lọc đơn hàng**. Khi quay lại từ chi tiết, URL bộ lọc được giữ trong phiên trình duyệt.

**Chờ xác nhận → Đã xác nhận → Đang chuẩn bị → Sẵn sàng giao → Đang giao → Hoàn thành**. Bếp báo sẵn sàng giao, nhân viên xử lý đơn bắt đầu giao và xác nhận hoàn thành. Khi người khác vừa sửa đơn, tải lại trước khi thao tác. Danh sách đang mở kiểm tra hàng chờ mỗi 8 giây và có nút làm mới giữ nguyên bộ lọc.

- Chi tiết có món, ảnh, số lượng, đơn giá chốt, giảm giá, phí giao, người nhận, ghi chú, phân công và lịch sử.
- Sửa thông tin trước khi đơn kết thúc; chỉ sửa món khi chờ xác nhận. Món cũ giữ giá cũ, món thêm dùng giá hiện tại. Đơn có ưu đãi cần hủy/tạo lại khi đổi món để tính đúng điều kiện mã.
- **Tạo thủ công** dùng cùng kiểm tra giá, giờ, ưu đãi và số lượng. **Tạo lại đơn** điền các món còn xác định được mã, cần kiểm tra giá hiện tại trước khi gửi.
- Hủy/từ chối phải có lý do; đơn, món và lịch sử vẫn được giữ. Khách chỉ tự hủy khi còn chờ xác nhận.
- Hủy trước khi bếp bắt đầu hoàn số lượng đúng một lần. Hủy sau khi bắt đầu chuẩn bị không tự đưa món đã làm về số có thể bán; nếu thực tế có phần bán tiếp được, điều chỉnh riêng với lý do.
- **Phiếu bếp** bỏ thông tin người nhận/tài chính; **Phiếu giao** có thông tin giao và thanh toán. Dùng nút In phiếu trong trang phiếu.
- Đơn nhập cũ thiếu ngày/trạng thái/chứng từ giữ **Chưa phân loại / Chưa đối soát**. Chọn Tất cả để tìm đơn thiếu ngày. Đối chiếu trước khi phân loại, không gán ngày/tiền thu giả. Món cũ thiếu mã không thể tự động điền vào đơn mới.

Tài khoản **Bếp** chỉ thấy mã, món, số lượng, ghi chú bếp, thời gian chờ và thao tác chuẩn bị. Bếp bấm **Bắt đầu chuẩn bị** rồi **Báo sẵn sàng giao**. Trang kiểm tra thay đổi mỗi 20 giây và báo để bấm Làm mới, giữ biểu mẫu đang thao tác. Âm báo mặc định tắt, phải chủ động bật.

## Thu tiền và báo cáo

**Hoàn thành không tự ghi nhận đã thu.** Mở đơn và ghi số tiền thực nhận bằng đồng, tham chiếu/phiếu thu, ghi chú. Hoàn tiền dùng số âm và lý do. Không thu vượt tổng đơn hoặc hoàn vượt số đã thu. Chứng từ được giữ; sửa sai bằng chứng từ bù.

Tổng quan phân biệt giá trị đơn hoàn thành theo ngày tạo đơn, tiền thu trừ hoàn theo ngày chứng từ, và phần còn phải thu của đơn chưa hủy. Đơn cũ chưa đối soát có thể tăng số còn phải thu khi chọn Tất cả; đó không phải bằng chứng khách thực sự còn nợ. Chưa có giá vốn/chi phí nên không báo lợi nhuận.

Báo cáo gồm đơn, hủy/từ chối, món bán hoàn thành, khách mua hoàn thành, mã ưu đãi, số dư hiện tại và thu/hoàn. CSV UTF-8 mở bằng Excel, đối chiếu được mã đơn/chứng từ; không xuất điện thoại/email/địa chỉ người nhận. Bảng xem tối đa 100 dòng, CSV xuất đầy đủ theo bộ lọc. Số dư là hiện tại, không phải tồn lịch sử. Nội dung có thể thành công thức được vô hiệu hóa trong CSV. Nhật ký ghi người, thời gian, thao tác, đối tượng; không có chức năng xóa nhật ký.

## Món, ảnh và ưu đãi

- Giá món, phí giao, tối thiểu và giảm cố định nhập theo **nghìn đồng**; chứng từ và CSV dùng **đồng**. Giới hạn đơn 2 tỷ đồng phù hợp cột tiền lịch sử. Thời gian mới lưu UTC, ngày/giờ giao diện vận hành theo Việt Nam.
- Sản phẩm có đơn vị, nổi bật, thứ tự, giờ bán riêng (hỗ trợ qua đêm). Bỏ hai giờ để theo giờ cửa hàng. Thùng rác/ngừng bán chặn đặt mới; khôi phục giữ thông tin. Nhân bản tạo món chưa mở bán, không sao chép số dư hữu hạn.
- Hàng loạt chỉ áp dụng món đã tích trên trang hiện tại. Xóa danh mục đang có món cần chọn danh mục nhận món; không chọn thì backend từ chối. Ẩn danh mục chặn đặt mới món thuộc danh mục.
- Giữ bốn vị trí ảnh hiện có; vị trí 1 là ảnh chính. Upload hoặc chọn lại từng vị trí từ thư viện để thay/sắp thứ tự. Thư viện quản lý ảnh tải mới, mô tả, nơi đang dùng; chưa tự nhập toàn bộ ảnh/atlas cũ. Ảnh mới tối đa 4 MB/16 triệu pixel, tối ưu WebP tối đa 2.000px khi có GD. Không bỏ ảnh đang dùng; tệp gốc vẫn giữ khi bỏ khỏi thư viện để tránh hỏng tham chiếu cũ.
- Mã có phần trăm/số tiền, tối thiểu, trần giảm, thời hạn, giới hạn lượt, phạm vi món/danh mục/khách. Món và danh mục kết hợp “hoặc”; chỉ giảm trên tiền món đủ điều kiện. Mỗi đơn một mã, không cộng dồn. Sửa mã không đổi giảm giá đơn cũ. Lượt đã dùng không tự hoàn khi hủy.

## Khách, nội dung và nhân viên

- Hồ sơ khách: lịch sử đúng tài khoản, chi tiêu từ đơn hoàn thành, ghi chú, sửa tên/email, khóa/mở, tạo đơn. Khóa/đổi quyền thu hồi phiên; không hiển thị mật khẩu.
- Hỗ trợ: mới/đang xử lý/đã xử lý/thư rác/thùng rác; tìm/lọc, phân công, ghi chú, gắn mã đơn/tài khoản. Chọn lại Mới/khôi phục để phục hồi. Không có nút gửi email trả lời tự động.
- Nội dung: sửa banner, ảnh chung/ảnh điện thoại/vùng ưu tiên, nút liên kết nội bộ, giới thiệu, hướng dẫn, câu hỏi bổ sung, liên hệ và footer. Lưu nháp → xem trước desktop/điện thoại → xuất bản. Có khôi phục về nháp. Nội dung trống dùng mặc định đã duyệt; chủ quán cần kiểm tra đường dẫn nút có thật.
- Bài viết có nháp/xuất bản/gỡ, xem trước, lịch sử và khôi phục. Văn bản được escape, không cần HTML/CSS. Các hướng dẫn hệ thống về đăng nhập/hủy vẫn giữ đúng quy tắc website.
- Vai trò: chủ quán toàn quyền; quản lý vận hành/báo cáo; bán hàng đơn/khách/thu tiền/hỗ trợ; bếp chỉ chuẩn bị; nội dung món/danh mục/nội dung/ảnh.
- Có quyền tùy chỉnh xem/thêm/sửa/xóa/xuất/thu tiền/cấu hình theo module. Phải cấp Xem trước thao tác. Chủ quán luôn toàn quyền; không khóa/hạ quyền chủ quán hoạt động cuối cùng. Nhân viên mới phải đổi mật khẩu tạm lần đầu.

## Giới hạn và cấu hình còn phụ thuộc thực tế

Hiện dùng giao hàng, phí cố định, thu khi nhận. Chưa bật nhận tại quán/biến thể, cổng thanh toán, tích hợp vận chuyển hoặc gửi trả lời hỗ trợ. Khu vực phục vụ là thông tin để khách và nhân viên đối chiếu; **chưa tự xác minh tọa độ/địa chỉ**. Nhân viên xác minh trước khi xác nhận. Có CSV, chưa có XLSX riêng. Gallery giữ bốn ảnh, không phải số ảnh không giới hạn. Banner chọn trái/giữa/phải và ảnh điện thoại riêng, chưa có crop trực quan. Chưa có kéo/thả trang hoặc lịch xuất bản tự động.

Chưa thử máy in thật, thiết bị cảm ứng vật lý, screen reader, tải lớn hoặc nhiều tiến trình đặt hàng cạnh tranh. Bếp dùng polling, không phải WebSocket. Các fixture trình duyệt không thay thế nghiệm thu trên thiết bị thật.

## Bằng chứng kiểm thử

Hai migration chỉ bổ sung cấu trúc. Dữ liệu thật lúc khảo sát: 24 món, 1 đơn, 24 dòng món, 4 tài khoản, 0 liên hệ. Không đặt/hủy/thu tiền hay gửi email tới khách thật để thử.

Test dùng **foodfast_v2_test** và rollback transaction. Script fixture từ chối database thật và có `--cleanup`. Không chạy song song các bài test trên cùng database.

```powershell
php vendor/phpunit/phpunit/phpunit --log-junit docs/operations-tests.xml
php work/operations-ui-fixture.php
# Server UI dùng .env.ui, database test, cổng 8013.
node work/check-operations.cjs
php work/operations-ui-fixture.php --cleanup
```

Xem `docs/operations-tests.xml`, `docs/operations/browser-checks.json` và ảnh render tại `docs/operations/`. Số trên ảnh là fixture riêng, không phải doanh thu thật. Kết quả review cuối ghi trong `docs/operations/REVIEW.md`.
