@extends('layouts.store')
@section('title',$product->tensp.' · Bếp Sớm')
@section('content')
<div class="container page-section">
<nav class="breadcrumb" aria-label="Đường dẫn món ăn"><a href="{{ route('catalog') }}">Thực đơn</a> / @if($product->category)<a href="{{ route('catalog',['nhom_id'=>$product->nhom_id]) }}">{{ $product->category->tennhom }}</a> / @endif<span aria-current="page">{{ $product->tensp }}</span></nav>
<div class="detail-grid">
@php($galleryImages=\App\Support\FoodImage::gallery($product))
@php($hasComboCover = str_starts_with($product->masp, 'FF-COMBO-') && str_starts_with($product->img1 ?? '', 'combo-'))
<div @class(['gallery', 'combo-gallery' => $hasComboCover]) data-product-gallery>
<button type="button" class="gallery-open" data-image-open aria-haspopup="dialog" aria-controls="product-image-viewer" aria-label="Phóng to ảnh {{ $product->tensp }}">
@include('partials.food-picture',['filename'=>$galleryImages[0] ?? $product->img1,'alt'=>$product->tensp,'pictureClass'=>'detail-image','imageId'=>'main-product-image','imageWidth'=>960,'eager'=>true])
<span class="gallery-open-label" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M8 3H3v5M16 3h5v5M21 16v5h-5M8 21H3v-5M3 3l6 6M21 3l-6 6M21 21l-6-6M3 21l6-6"/></svg></span></button>
@if(count($galleryImages)>1)
<div class="thumbnails" role="group" aria-label="{{ $hasComboCover ? 'Ảnh cả combo và từng món' : 'Các góc ảnh của món' }}">
    @foreach($galleryImages as $filename)
        <button type="button" data-gallery="{{ \App\Support\FoodImage::url($filename, 960) }}"
                data-gallery-retina="{{ \App\Support\FoodImage::retinaUrl($filename, 960) }}"
                data-gallery-file="{{ $filename }}"
                aria-label="{{ $hasComboCover ? ($loop->first ? 'Xem ảnh cả combo' : 'Xem ảnh món '.$loop->index.' trong combo') : 'Xem ảnh '.$loop->iteration.' của '.$product->tensp }}"
                aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
            @include('partials.food-picture', ['filename'=>$filename, 'alt'=>'', 'imageWidth'=>200])
        </button>
    @endforeach
</div>
@endif

<p class="gallery-help">{{ $hasComboCover ? 'Chọn ảnh để xem cả combo hoặc từng món.' : 'Bấm vào ảnh để xem lớn và phóng to chi tiết.' }}</p>
<dialog id="product-image-viewer" class="image-viewer" aria-labelledby="image-viewer-title" aria-describedby="image-viewer-help">
<div class="image-viewer-header">
<div class="image-viewer-heading"><h2 id="image-viewer-title">{{ $product->tensp }}</h2><span data-image-count role="status" aria-live="polite"></span></div>
<div class="image-viewer-actions"><button type="button" class="image-control" data-image-zoom aria-label="Phóng to ảnh" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6M7 10h6M10 7v6"/></svg></button><button type="button" class="image-control" data-image-close autofocus aria-label="Đóng ảnh"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
</div>
<div class="image-viewer-stage" data-image-stage role="group" aria-label="Ảnh sản phẩm" tabindex="0"><div class="image-viewer-viewport" data-image-viewport><div data-image-canvas></div></div><p data-image-error role="status" hidden>Không tải được ảnh. Hãy chọn ảnh khác hoặc mở lại.</p></div>
<button type="button" class="image-control image-previous" data-image-previous aria-label="Ảnh trước"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m15 5-7 7 7 7"/></svg></button>
<button type="button" class="image-control image-next" data-image-next aria-label="Ảnh sau"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 5 7 7-7 7"/></svg></button>
<div class="image-viewer-footer"><div class="image-viewer-thumbnails" role="group" aria-label="Chọn ảnh sản phẩm">@foreach($galleryImages as $filename)<button type="button" data-image-select="{{ $loop->index }}" data-image-source="{{ \App\Support\FoodImage::url($filename,0) }}" aria-label="Xem ảnh {{ $loop->iteration }} của {{ $product->tensp }}" aria-pressed="{{ $loop->first?'true':'false' }}">@include('partials.food-picture',['filename'=>$filename,'alt'=>'','imageWidth'=>200])</button>@endforeach</div>
<p id="image-viewer-help">Cuộn hoặc chạm hai lần để phóng to · Esc để đóng</p></div>
</dialog>
</div>
<div class="detail-copy"><h1>{{ $hasComboCover ? explode(' · ', $product->tensp, 2)[0] : $product->tensp }}</h1><div class="prices large"><strong>{{ number_format($product->dongiamoi*1000,0,',','.') }}đ</strong>@if($product->dongiacu>$product->dongiamoi)<del>{{ number_format($product->dongiacu*1000,0,',','.') }}đ</del>@endif</div>
<p class="detail-description">{{ $product->mota }}</p>
@if($ingredients = config('menu_ingredients')[$product->masp][$product->tensp] ?? null)
<section class="dish-ingredients">
    <h2>Thành phần tham khảo</h2>
    <p>{{ $ingredients }}.</p>
    <small>Nếu bạn có dị ứng, hãy hỏi Bếp Sớm trước khi đặt món.</small>
</section>
@endif
<form class="add-cart-form" method="post" action="{{ route('cart.add') }}" data-add-cart>@csrf<input type="hidden" name="masp" value="{{ $product->masp }}"><label for="quantity">Số lượng</label><div class="add-cart-controls"><div class="quantity-control"><button type="button" data-step="-1" aria-label="Giảm số lượng">−</button><input id="quantity" name="soluong" type="number" min="1" max="999" value="1" required><button type="button" data-step="1" aria-label="Tăng số lượng">+</button></div><button class="button button-dark" type="submit"><x-icon name="bag"/>Thêm vào giỏ hàng</button></div></form>
<details class="product-details" open><summary>Thông tin sản phẩm</summary><dl>@foreach(['masp'=>'Mã sản phẩm','xuatxu'=>'Xuất xứ','ngaydang'=>'Ngày đăng','kichthuoc'=>'Kích thước','giongloai'=>'Giống loại'] as $key=>$label)@if($product->$key)<div><dt>{{ $label }}</dt><dd>{{ $product->$key }}</dd></div>@endif @endforeach</dl></details>
</div></div>
<div class="detail-sections">@foreach(['ghichu'=>'Ghi chú','diemnoibat'=>'Điểm nổi bật','dieukienchamsoc'=>'Điều kiện chăm sóc','cachchamsoc'=>'Cách chăm sóc'] as $key=>$label)@if(trim($product->$key??''))<details><summary>{{ $label }}</summary><p>{{ $product->$key }}</p></details>@endif @endforeach</div>
@if($related->isNotEmpty())<div class="section-heading"><h2>Có thể bạn cũng thích</h2></div><div class="product-grid">@foreach($related as $product)@include('partials.product')@endforeach</div>@endif
</div>
@endsection
