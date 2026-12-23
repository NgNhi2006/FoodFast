# ThreeUI trong FoodFastV2

Đã cài `@designcodeio/threeui` 1.2.0 cùng React, React DOM và Three.js bằng npm. Các phiên bản cụ thể được lưu trong `package-lock.json`.

## Tác dụng

ThreeUI cung cấp component React với hiệu ứng nền shader/WebGL, 3D, chữ và chuyển động tương tác. Phù hợp để trang trí banner, trang giới thiệu hoặc landing page. Nó không xử lý đặt món, giỏ hàng, thanh toán hay cơ sở dữ liệu.

Nguồn và danh mục: https://github.com/MengTo/threeui và https://threeui.com. Bản Community miễn phí; component Pro không nằm trong gói Community. Mã Community được cấp phép MIT; tài nguyên/font có thông báo giấy phép riêng trong gói.

## Dùng ngay trong Blade

Đã chuẩn bị component nền trang trí `resources/views/components/threeui-background.blade.php`. Chèn vào vị trí cần hiệu ứng trong một view Blade:

```blade
<x-threeui-background />
```

Tùy chỉnh chiều cao, tốc độ và sắc độ (hue tính theo độ):

```blade
<x-threeui-background height="420px" :speed="0.6" :hue="25" class="my-threeui-banner" />
```

Đây là vùng nền trang trí độc lập, được ẩn khỏi trình đọc màn hình; đặt tiêu đề/nút của bạn ở bên ngoài vùng này. Khi người dùng bật giảm chuyển động, component giữ nền tĩnh mặc định.

Build sau khi sửa JavaScript hoặc trước khi triển khai:

```powershell
npm run build
```

Khi phát triển có thể chạy `npm run dev` trong một terminal riêng và giữ Laravel chạy như bình thường. Máy mới cần chạy `npm ci` trước. Thư mục `public/build` là kết quả build cần đưa lên máy chủ; máy chủ không cần chạy Node liên tục khi dùng bản build.

Component Blade tự tải entry Vite `resources/js/threeui.js` và CSS của thư viện một lần trên mỗi trang. Trang chưa chèn component vẫn dùng CSS/JavaScript hiện có.

## Banner trang chủ

Banner hiện hiển thị lại ảnh bàn bánh và cà phê của Bếp Sớm, kèm nhãn “Ảnh minh họa”. Đã bỏ vùng demo khối trừu tượng và ba nút chọn mẫu vì không phù hợp với cửa hàng bánh.

Hiệu ứng hiện tại nằm trực tiếp trên ảnh: một vùng gợn nhỏ đi theo con trỏ chuột. Đây là shader ảnh **tự viết bằng Three.js**, lấy cảm hứng từ cách trình bày ảnh tương tác, không phải component đóng gói của ThreeUI. Mã ở `resources/js/bakery-hero.js`. Thư viện ThreeUI vẫn được cài để có thể dùng ở các vị trí phù hợp sau này; trang chủ không tải entry `threeui.js` hoặc CSS của thư viện.

Ảnh HTML luôn hiện trước. Three.js chỉ tải khi rê chuột vào ảnh. Khi rời chuột, hiệu ứng mờ đi và canvas được ẩn; khi ảnh ra khỏi màn hình, tab bị ẩn hoặc bật giảm chuyển động, vòng vẽ dừng. Điện thoại dùng ảnh tĩnh. Nếu WebGL không khởi tạo được, ảnh gốc vẫn hiển thị.

Đã kiểm tra production build, biên dịch Blade, khởi tạo khi rê chuột, dừng và hiện lại ảnh gốc sau khi rời chuột, chế độ giảm chuyển động, không tràn ngang và nhãn minh họa ở viewport 390px, không console error/warning. Ảnh kiểm tra ở `.impeccable/review/bakery-photo-motion/`. Chưa đo FPS hoặc GPU trên điện thoại thật. Entry trang chủ khoảng 2 KB gzip; Three.js tải khi tương tác khoảng 196 KB gzip.

## Dùng component khác

Xem component trên danh mục ThreeUI, rồi kiểm tra tên export và props thực tế trong `node_modules/@designcodeio/threeui/lib-dist/package-components/`. Thêm import cụ thể vào entry JavaScript và mount bằng React. Ví dụ đang dùng:

```js
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { EmeraldHorizonBackground } from '@designcodeio/threeui/components/EmeraldHorizonBackground';
import '@designcodeio/threeui/style.css';

// element là một thẻ DOM có chiều cao rõ ràng.
createRoot(element).render(createElement(EmeraldHorizonBackground, {
    speed: 0.6,
    hue: 25,
}));
```

README upstream minh họa `AtTheHorizon`, nhưng bản npm 1.2.0 đã cài không export tên này. Component mẫu ở đây dùng `EmeraldHorizonBackground` đã kiểm tra có trong gói.

Một số component khác dùng iframe/HTML và cần sao chép đúng runtime assets từ `node_modules/@designcodeio/threeui/lib-dist/assets/` sang `public/`, hoặc cấu hình `sourceUrl`/`assetBaseUrl` nếu component hỗ trợ. Mẫu EmeraldHorizon không cần bước sao chép assets.

Hiệu ứng WebGL dùng GPU; nên dùng có chọn lọc và kiểm tra trên điện thoại. Thành phần cha cần chiều cao rõ ràng để nền hiển thị đúng.
