@extends('layouts.store')
@section('title','Câu chuyện Bếp Sớm · Bánh và cà phê')
@push('head')
<link rel="stylesheet" href="{{ asset('css/about.css') }}?v={{ filemtime(public_path('css/about.css')) }}">
@endpush
@section('content')
@php
    $favourites=collect(['Croissant bơ','Bánh mì trứng','Tiramisu'])->map(fn($name)=>$menuProducts->firstWhere('tensp',$name))->filter();
    if($favourites->isEmpty()) $favourites=$menuProducts->take(3);
    $descriptions=[
        'Croissant bơ'=>'Lớp vỏ mỏng, ruột bánh xốp và vị bơ. Gợi ý của Bếp Sớm là dùng cùng latte để vị cà phê dịu lại bên miếng bánh.',
        'Bánh mì trứng'=>'Ổ bánh mì kẹp trứng, rau và phần nhân mặn. Một lựa chọn quen thuộc khi bạn muốn bắt đầu bằng bữa sáng có bánh mì.',
        'Tiramisu'=>'Vị cà phê, lớp kem và cacao trong một phần bánh. Hợp với lúc bạn muốn dành thời gian nhâm nhi hơn một chút.'
    ];
    $feature=$favourites->first();
    $availableCategories=$categories->filter(fn($category)=>$menuProducts->contains('nhom_id',$category->id));
@endphp
<div class="about-page">
<section class="about-intro container" aria-labelledby="about-title">
    <a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Giới thiệu</a>
    <div class="about-hero">
        <div class="about-hero-copy">
            <h1 id="about-title">Bếp Sớm,<br>tiệm bánh cho<br>những bữa thân quen</h1>
            <p>Bánh mì cho bữa sáng, croissant bên ly cà phê, một phần bánh ngọt để mang tới cuộc hẹn. Bếp Sớm gom những món ấy vào một thực đơn, để bạn dễ chọn cho mình và người đi cùng.</p>
            <div class="about-actions"><a class="button button-dark" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a><a class="text-link" href="#about-story">Chuyện của tiệm <x-icon name="arrow"/></a></div>
        </div>
        <figure class="about-hero-photo"><img src="{{ asset('brand/brand-hero.webp') }}" alt="Croissant, bánh cuộn quế và bánh dâu bên tách cà phê" width="1672" height="941" fetchpriority="high" decoding="async"></figure>
    </div>
</section>

<section class="about-story container" id="about-story" aria-labelledby="about-story-title">
    <div class="about-story-heading"><h2 id="about-story-title">Hai chữ “Bếp Sớm”<br>bắt đầu từ một điều nhỏ</h2><p>Một bữa sáng được để tâm có thể làm cả ngày khác đi.</p></div>
    <div class="about-prose">
        @if(!empty($shopContent['about']))
            <p class="about-custom-story">{{ $shopContent['about'] }}</p>
        @else
            <p>Chúng mình chọn chữ “Bếp” vì thích cảm giác có người đang chuẩn bị một bữa ăn cho mình. Còn “Sớm” là lời nhắc dành thời gian cho bữa đầu ngày, trước khi công việc và những cuộc hẹn kéo mọi người đi.</p>
            <p>Từ ý nghĩ ấy, bánh và cà phê trở thành lời chào của tiệm. Bánh mì trứng giữ vị quen của bữa sáng Việt; croissant, bánh cuộn quế và tiramisu dành cho những lần muốn đổi món.</p>
            <p>Chúng mình muốn Bếp Sớm trở thành cái tên bạn nhớ đến khi cần bữa sáng: có món hợp khẩu vị, có phần mua thêm cho người bạn đang chờ, có chỗ để hỏi và góp ý sau bữa ăn.</p>
        @endif
    </div>
</section>

@if($feature)
<section class="about-favourites" aria-labelledby="about-favourites-title">
    <div class="container about-favourites-layout">
        <div class="about-favourites-visual"><div class="about-food-photo">@include('partials.food-picture',['filename'=>$feature->img1,'alt'=>$feature->tensp])</div><p>{{ $feature->tensp }} trong thực đơn Bếp Sớm</p></div>
        <div class="about-favourites-copy">
            <h2 id="about-favourites-title">{{ $favourites->count()===3?'Ba món để biết':'Khám phá' }}<br>khẩu vị của tiệm</h2>
            <div class="about-dish-list">
                @foreach($favourites as $meal)
                <article class="about-dish"><h3><a href="{{ route('product',$meal->masp) }}">{{ $meal->tensp }} <x-icon name="arrow"/></a></h3>@if(isset($descriptions[$meal->tensp]))<p>{{ $descriptions[$meal->tensp] }}</p>@else<p>Xem mô tả, hình ảnh và giá hiện tại của {{ mb_strtolower($meal->tensp) }} trong thực đơn.</p>@endif</article>
                @endforeach
            </div>
        </div>
        @if($availableCategories->isNotEmpty())<nav class="about-menu-links" aria-label="Các loại món tại Bếp Sớm"><p>Bạn cũng có thể chọn theo loại món</p><div>@foreach($availableCategories as $category)<a href="{{ route('catalog',['nhom_id'=>$category->id]) }}">{{ $category->tennhom }} <x-icon name="arrow"/></a>@endforeach</div></nav>@endif
    </div>
</section>
@endif

<section class="about-care container" aria-labelledby="about-care-title">
    <div><h2 id="about-care-title">Những điều tiệm<br>muốn làm cho tới</h2><p>Thực đơn có thể thêm món mới. Ba điều này là cách Bếp Sớm muốn bạn nhớ về mình.</p></div>
    <dl class="about-principles">
        <div><dt>Mỗi món có một vị riêng</dt><dd>Bánh mặn cần có phần nhân rõ vị, bánh bơ để hương bơ lên tiếng, bánh ngọt có vị cà phê, cacao hoặc trái cây làm điểm nhấn. Đó là khẩu vị chúng mình hướng tới khi chọn món cho tiệm.</dd></div>
        <div><dt>Một thực đơn cho nhiều người</dt><dd>Người thích bánh mì, người chọn salad, người chỉ cần một ly matcha. Cùng một đơn, mỗi người vẫn có thể chọn theo khẩu vị của mình.</dd></div>
        <div><dt>Hỏi kỹ để chọn đúng món</dt><dd>Nếu bạn cần biết thêm về thành phần hoặc có yêu cầu riêng, hãy trao đổi với tiệm trước khi đặt. Những góp ý sau bữa ăn cũng giúp chúng mình hiểu điều bạn thích và điều cần làm tốt hơn.</dd></div>
    </dl>
</section>

<section class="about-visit container" aria-labelledby="about-visit-title">
    <div class="about-visit-copy"><h2 id="about-visit-title">Ghé Bếp Sớm<br>từ đây</h2><p>Đặt bánh và đồ uống ngay trên website. Bạn đăng nhập, chọn món, điền thông tin nhận hàng và chọn chuyển khoản trước hoặc thanh toán khi nhận hàng. Đơn đã đặt được lưu trong tài khoản để xem lại.</p><a class="button button-dark" href="{{ route('catalog') }}">Chọn món tại Bếp Sớm <x-icon name="arrow"/></a></div>
    <div class="about-contact"><h3>Có điều muốn hỏi tiệm?</h3><p>Hỏi về món, trao đổi yêu cầu cho đơn hàng hoặc kể cho chúng mình nghe về bữa ăn vừa rồi.</p><a class="text-link" href="{{ route('contact') }}">Gửi lời nhắn cho Bếp Sớm <x-icon name="arrow"/></a><p class="about-contact-note">Bạn mới đặt lần đầu? <a href="{{ route('home') }}#order-title">Xem hướng dẫn đặt hàng</a></p></div>
</section>
</div>
@endsection
