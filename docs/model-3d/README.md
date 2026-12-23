# Bánh mì trứng — mô hình 3D chi tiết

Bản sửa theo yêu cầu: làm vỏ bánh, trứng và rau gần ảnh món hơn, vẫn xoay3D liên tục. File đang dùng: public/models/banh-mi-trung.glb, 10.421.596bytes. Chỉ nạp khi mở khung xem.

## Thay đổi hình dáng

Hai nửa bánh dùng cùng tiết diện ổ bánh, có đường xẻ phía trước và phần vỏ nối phía sau, thay cho hai ellipsoid rời. Tỷ lệ ngắn/dày hơn. Lòng trắng là bề mặt mỏng gợn không đều với mép chiên vàng và bọt nhỏ; lòng đỏ giảm độ dày và độ bóng. Rau là các mặt cong có silhouette lá thật, gân và texture, đặt quanh nhân để không che trứng. Dưa leo và đồ chua được sắp lại.

## Vật liệu và nguồn

Impeccable: đối chiếu ảnh FF-MORNING-02 và chỉnh hình dáng/ánh sáng. Imagegen: tạo ba texture nguyên bản — bread-real.webp (vỏ nứt giòn), cilantro-real.png (lá rau nền trong suốt), egg-white-real.webp (bề mặt trứng chiên). Bản nguồn ở real-crust-source.png, real-leaf-source.png, real-egg-source.png; realism-assets.json ghi file sinh. Prompt tạo vật liệu phẳng, ánh sáng đều, không chữ/đạo cụ; lá rau có alpha trong suốt.

Normal và roughness map được tính từ texture trong bước dựng vật liệu. Normal map được nhúng vào GLB thay cho bumpMap không được glTF chuẩn lưu trực tiếp. File có3 vật liệu dùng normal texture và1 vật liệu alpha-mask cho lá, tổng13 vật liệu và khoảng82.096 tam giác hình học. Mô hình được dựng trong resources/js/sandwich-model.js; xuất lại bằng work/export-sandwich-glb.cjs. Bản GLB cũ được giữ ở model-before-realism.glb để đối chiếu.

## Xem và kiểm tra

Three.js GLTFLoader + OrbitControls giữ hình học nhất quán ở mọi góc. Kéo chuột/cảm ứng để xoay ngang/dọc, wheel/pinch zoom, Esc/nút X đóng, nền trắng. Studio environment giúp vật liệu phản xạ mềm; bóng giữa các lớp nhân tạo chiều sâu. Shadow map được tính một lần vì vật thể/đèn đứng yên và chỉ camera chuyển động; không tính lại bóng mỗi frame. Dừng vòng vẽ khi đóng/ẩn tab, giữ model để mở lại.

Kiểm tra bằng Chrome/Playwright tại1440px và390px: tải đúng GLB khi mở, không có frame ảnh/JSON hoặc request spin-clean, xoay ngang/dọc, zoom, Esc, khôi phục focus/cuộn và mở lại không nhân đôi canvas. Không lỗi JavaScript. npm run build và ProductGalleryTest (3 bài,9 assertions) đạt. checks.json và ảnh front/rotated là bằng chứng bản cuối. Chưa đo FPS trên điện thoại vật lý.

Đây vẫn là mô hình dựng và texture minh họa, không phải scan của bánh thật. Phạm vi lần này là FF-MORNING-02; các món khác chưa được dựng3D.
