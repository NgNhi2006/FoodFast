@php($comboParts = str_starts_with($product->masp, 'FF-COMBO-') ? explode(' · ', $product->tensp, 2) : [$product->tensp])
<article @class(['product-card', 'combo-card' => str_starts_with($product->img1 ?? '', 'combo-')])>
<a class="product-photo" href="{{ route('product',$product->masp) }}">@include('partials.food-picture',['filename'=>$product->img1,'alt'=>$product->tensp,'imageWidth'=>360])</a>
<div class="product-info">
<a @class(['product-name', 'combo-title' => isset($comboParts[1])]) href="{{ route('product',$product->masp) }}">{{ $comboParts[0] }}</a>
@isset($comboParts[1])<p class="combo-dishes">{{ $comboParts[1] }}</p>@endisset
<div class="product-bottom"><div class="prices"><strong>{{ number_format($product->dongiamoi*1000,0,',','.') }}<small>đ</small></strong>@if($product->dongiacu>$product->dongiamoi)<del>{{ number_format($product->dongiacu*1000,0,',','.') }}đ</del>@endif</div>
@if(($product->stock!==null && $product->stock<=0) || !\App\Support\ShopSettings::productAvailable($product))<span class="status">{{ $product->stock!==null && $product->stock<=0?'Hết món':'Ngoài giờ bán' }}</span>@else
<form method="post" action="{{ route('cart.add') }}" data-add-cart>@csrf<input type="hidden" name="masp" value="{{ $product->masp }}"><input type="hidden" name="soluong" value="1"><button class="add-button" type="submit" aria-label="Thêm {{ $product->tensp }} vào giỏ hàng"><x-icon name="plus"/></button></form>
@endif</div></div>
</article>
