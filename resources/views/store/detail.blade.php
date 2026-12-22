@extends('layouts.store')
@section('title',$product->tensp.' · Bếp Ấm')
@section('content')
<div class="container page-section">
<nav class="breadcrumb" aria-label="Đường dẫn món ăn"><a href="{{ route('catalog') }}">Thực đơn</a> / @if($product->category)<a href="{{ route('catalog',['nhom_id'=>$product->nhom_id]) }}">{{ $product->category->tennhom }}</a> / @endif<span aria-current="page">{{ $product->tensp }}</span></nav>
<div class="detail-grid">
@php($turntableImages=\App\Support\FoodImage::turntable($product))
@php($galleryImages=\App\Support\FoodImage::gallery($product))
<div class="gallery" data-product-gallery>
<button type="button" class="gallery-open" data-image-open aria-haspopup="dialog" aria-controls="product-image-viewer" aria-label="Phóng to ảnh {{ $product->tensp }}">
@include('partials.food-picture',['filename'=>$galleryImages[0] ?? $product->img1,'alt'=>$product->tensp,'pictureClass'=>'detail-image','imageId'=>'main-product-image','eager'=>true])
<span class="gallery-open-label">Phóng to ảnh @if($turntableImages) · Xem 360° @endif</span></button>
@if(count($galleryImages)>1)
<div class="thumbnails">@foreach($galleryImages as $filename)<button type="button" data-gallery="{{ \App\Support\FoodImage::url($filename,720) }}" data-gallery-file="{{ $filename }}" aria-label="Xem ảnh {{ $loop->iteration }} của {{ $product->tensp }}" aria-pressed="{{ $loop->first?'true':'false' }}">@include('partials.food-picture',['filename'=>$filename,'alt'=>''])</button>@endforeach</div>
@endif

<p class="gallery-help">Chạm vào ảnh để xem lớn và phóng to chi tiết.</p>
<dialog id="product-image-viewer" class="image-viewer" aria-labelledby="image-viewer-title" aria-describedby="image-viewer-help">
<div class="image-viewer-header"><h2 id="image-viewer-title">{{ $product->tensp }}</h2><button type="button" class="button button-light" data-image-close autofocus>Đóng ảnh</button></div>
@if($turntableImages)<div class="image-viewer-modes" role="group" aria-label="Chế độ xem ảnh"><button type="button" data-image-mode="photo" aria-pressed="true">Ảnh chi tiết</button><button type="button" data-image-mode="turntable" aria-pressed="false">Xem 360°</button></div>
<script type="application/json" data-turntable-frames>@json(array_map(fn($file)=>\App\Support\FoodImage::url($file),$turntableImages))</script>@endif
<div class="image-viewer-stage" data-image-stage role="group" tabindex="0" aria-label="Ảnh sản phẩm. Dùng các phím mũi tên để di chuyển khi đã phóng to."><div data-image-canvas></div><p data-image-error hidden>Không tải được ảnh. Hãy đóng và mở lại.</p></div>
@if($turntableImages)<div class="image-turn-controls" hidden><label for="image-angle">Góc nhìn</label><input id="image-angle" type="range" min="0" max="360" step="1" value="0"><output for="image-angle" data-image-angle aria-live="polite">0°</output></div>@endif
<div class="image-viewer-tools"><label for="image-zoom">Phóng to</label><input id="image-zoom" type="range" min="100" max="300" step="25" value="100"><output for="image-zoom" data-image-scale aria-live="polite">100%</output><button type="button" class="button button-light" data-image-reset>Về ban đầu</button></div>
<p id="image-viewer-help"><span data-image-instruction>Kéo để xem chi tiết sau khi phóng to.</span> Nhấn Esc hoặc Đóng ảnh để quay lại.</p>

</dialog>
</div>
<div class="detail-copy"><h1>{{ $product->tensp }}</h1><div class="prices large"><strong>{{ number_format($product->dongiamoi*1000,0,',','.') }}đ</strong>@if($product->dongiacu>$product->dongiamoi)<del>{{ number_format($product->dongiacu*1000,0,',','.') }}đ</del>@endif</div>
<p class="detail-description">{{ $product->mota }}</p>
<form class="add-cart-form" method="post" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="masp" value="{{ $product->masp }}"><label for="quantity">Số lượng</label><div class="add-cart-controls"><div class="quantity-control"><button type="button" data-step="-1" aria-label="Giảm số lượng">−</button><input id="quantity" name="soluong" type="number" min="1" max="999" value="1" required><button type="button" data-step="1" aria-label="Tăng số lượng">+</button></div><button class="button button-dark" type="submit"><x-icon name="bag"/>Thêm vào giỏ hàng</button></div></form>
<details class="product-details" open><summary>Thông tin sản phẩm</summary><dl>@foreach(['masp'=>'Mã sản phẩm','xuatxu'=>'Xuất xứ','ngaydang'=>'Ngày đăng','kichthuoc'=>'Kích thước','giongloai'=>'Giống loại'] as $key=>$label)@if($product->$key)<div><dt>{{ $label }}</dt><dd>{{ $product->$key }}</dd></div>@endif @endforeach</dl></details>
</div></div>
<div class="detail-sections">@foreach(['ghichu'=>'Ghi chú','diemnoibat'=>'Điểm nổi bật','dieukienchamsoc'=>'Điều kiện chăm sóc','cachchamsoc'=>'Cách chăm sóc'] as $key=>$label)@if(trim($product->$key??''))<details><summary>{{ $label }}</summary><p>{{ $product->$key }}</p></details>@endif @endforeach</div>
@if($related->isNotEmpty())<div class="section-heading"><h2>Có thể bạn cũng thích</h2></div><div class="product-grid">@foreach($related as $product)@include('partials.product')@endforeach</div>@endif
</div>
@endsection
