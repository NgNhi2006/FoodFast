@extends('layouts.store')
@php($showFilm = empty($shopContent['hero_image']) && empty($shopContent['hero_phone_image']))
@php($filmPath = Route::has('home.banner') ? 'banner/' : 'brand/')
@push('head')
@if($showFilm)
<link rel="preload" as="image" href="{{ asset($filmPath.'binh-minh-v4.webp') }}" fetchpriority="high">
<script defer src="{{ asset('js/home-video.js') }}?v={{ filemtime(public_path('js/home-video.js')) }}"></script>
@endif
<link rel="stylesheet" href="{{ asset('css/home-contact.css') }}?v={{ filemtime(public_path('css/home-contact.css')) }}">
<link rel="stylesheet" href="{{ asset('css/home-hero.css') }}?v={{ filemtime(public_path('css/home-hero.css')) }}">
<link rel="stylesheet" href="{{ asset('css/home-guide.css') }}?v={{ filemtime(public_path('css/home-guide.css')) }}">
@endpush
@section('title','Bếp Sớm · Hương bánh, chút bình yên')
@section('content')
@php($featured=$products->whereIn('masp',['FF-MORNING-01','FF-MORNING-07','FF-MORNING-15','FF-MORNING-19'])->take(4))
@if($featured->count()<4)@php($featured=$products->take(4))@endif
@if($products->where('featured',1)->isNotEmpty())@php($featured=$products->where('featured',1)->sortBy('sort_order')->take(4))@endif
@php($drink=$products->firstWhere('masp','FF-MORNING-19') ?? $products->firstWhere('masp','FF-MORNING-06') ?? $products->last())
<section class="brand-hero {{ $showFilm ? 'brand-hero-sunrise' : 'brand-hero-five' }}" aria-labelledby="brand-hero-title">
@if($showFilm)
<div class="sunrise-film">
    <video id="sunrise-video" autoplay muted playsinline loop preload="none" poster="{{ asset($filmPath.'binh-minh-v4.webp') }}"
           aria-label="Mặt trời cookie trên đồi bánh, chocolate nóng và croissant kem dâu">
        <source media="(max-width: 900px)" src="{{ asset($filmPath.'binh-minh-v4-small.mp4') }}" type="video/mp4">
        <source src="{{ asset($filmPath.'binh-minh-v4.mp4') }}" type="video/mp4">
    </video>
    <button type="button" class="sunrise-toggle" aria-controls="sunrise-video" aria-label="Phát video" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
            <path class="sunrise-play" d="M6 3.8a1 1 0 0 1 1.52-.86l13.2 8.2a1 1 0 0 1 0 1.72l-13.2 8.2A1 1 0 0 1 6 20.2Z"/>
            <path class="sunrise-pause" d="M5 4h5v16H5zm9 0h5v16h-5z"/>
        </svg>
    </button>
</div>
@endif
<div class="brand-hero-copy">
@if($showFilm)
<h1 id="brand-hero-title">
    @if(!empty($shopContent['hero_title'])){{ $shopContent['hero_title'] }}@else<span>Nắng còn mơ,</span> <em>bơ đã thức.</em>@endif
</h1>
<p>
    @if(!empty($shopContent['hero_lead']))
        {{ $shopContent['hero_lead'] }}
    @else
        Vàng ươm một góc ban mai,<br>
        Bếp vừa nướng nắng, mời ai ăn cùng.
    @endif
</p>
@else
<h1 id="brand-hero-title" class="brand-hero-poem">@if(!empty($shopContent['hero_title'])){{ $shopContent['hero_title'] }}@else<span><span>Gói chút hương bánh</span> <span>vào ngày mới,</span></span> <span><span>để những điều bình thường</span> <span>cũng hóa thân quen.</span></span>@endif</h1>
<p class="brand-hero-lead">{{ ($shopContent['hero_lead'] ?? '') ?: 'Mùi cà phê giữ chân buổi sáng, hương bánh thơm níu lại chút bình yên.' }}</p>
@endif
<div class="brand-hero-actions"><a class="button button-dark" href="{{ ($shopContent['button_url']??'') ?: route('catalog') }}">{{ ($shopContent['button_text']??'') ?: 'Khám phá thực đơn' }} <x-icon name="arrow"/></a><a class="text-link" href="#foodfast-story">Câu chuyện Bếp Sớm <x-icon name="arrow"/></a></div>
</div>
@unless($showFilm)
<figure class="brand-hero-photo" data-bakery-hero>
@if(!empty($shopContent['hero_phone_image']))<picture style="display:contents"><source media="(max-width:700px)" srcset="{{ asset('upload/'.$shopContent['hero_phone_image']) }}">@endif
<img src="{{ !empty($shopContent['hero_image']) ? asset('upload/'.$shopContent['hero_image']) : asset('brand/brand-hero.webp') }}" alt="Bàn bánh và cà phê trong ánh sáng ấm" width="1672" height="941" fetchpriority="high" decoding="async" @if(!empty($shopContent['hero_image'])) style="object-position:{{ $shopContent['hero_focus']??50 }}% 50%" @endif>
@if(!empty($shopContent['hero_phone_image']))</picture>@endif
</figure>
@vite('resources/js/bakery-hero.js')
@endunless
</section>
<section class="brand-intro container" id="foodfast-story" aria-labelledby="intro-title"><h2 id="intro-title">Một thực đơn.<br>Nhiều khẩu vị.</h2><div><p>Không phải lúc nào bạn cũng muốn cùng một món. Có hôm là bánh mì mặn, có hôm là một miếng bánh kem, có hôm chỉ cần một ly cà phê.</p><p>Bếp Sớm dành chỗ cho những lựa chọn ấy — để bạn khám phá từng loại món, xem rõ giá và chọn phần ăn theo ý mình.</p><a class="text-link" href="{{ route('about') }}">Tìm hiểu về Bếp Sớm <x-icon name="arrow"/></a></div></section>
<section class="brand-categories container" aria-labelledby="categories-title"><div class="section-heading"><div><h2 id="categories-title">Hôm nay, bạn thích gì?</h2><p>Khám phá thực đơn theo từng loại món.</p></div><a class="text-link" href="{{ route('catalog') }}">Xem tất cả <x-icon name="arrow"/></a></div><div class="brand-category-grid">
@foreach($categories as $category)@php($sample=$products->firstWhere('nhom_id',$category->id))@if($sample)<a class="brand-category" href="{{ route('catalog',['nhom_id'=>$category->id]) }}"><div class="brand-category-photo">@include('partials.food-picture',['filename'=>$sample->img1,'alt'=>''])</div><h3>{{ $category->tennhom }}</h3><span>{{ $products->where('nhom_id',$category->id)->count() }} món <x-icon name="arrow"/></span></a>@endif @endforeach
</div></section>
<section class="brand-featured" aria-labelledby="featured-title"><div class="container"><div class="section-heading"><div><h2 id="featured-title">Một vài món để bắt đầu</h2><p>Từ lớp bánh bơ đến một ly matcha — bạn chọn món nào?</p></div><a class="text-link" href="{{ route('catalog') }}">Khám phá thêm <x-icon name="arrow"/></a></div><div class="product-grid">@foreach($featured as $product)@include('partials.product')@endforeach</div></div></section>
@if($drink)<section class="brand-pairing container" aria-labelledby="pairing-title"><div class="brand-pairing-photo">@include('partials.food-picture',['filename'=>$drink->img1,'alt'=>$drink->tensp])</div><div class="brand-pairing-copy"><h2 id="pairing-title">Một món bánh.<br>Thêm một ly bạn thích.</h2><p>Cà phê, latte, matcha hay trà đào: chọn thêm đồ uống để dùng cùng món ăn, hoặc dành riêng cho một khoảng nghỉ.</p><a class="button button-dark" href="{{ route('catalog',['nhom_id'=>91003]) }}">Xem đồ uống <x-icon name="arrow"/></a></div></section>@endif
<div class="home-guide container">
<section class="brand-order" aria-labelledby="order-title">
<div class="guide-intro"><h2 id="order-title">Đặt món,<br><em>thật nhẹ nhàng.</em></h2><p>{{ ($shopContent['ordering_guide']??'') ?: 'Chọn món bạn thích, kiểm tra giỏ hàng rồi gửi đơn đến Bếp Sớm.' }}</p><a class="button button-dark" href="{{ route('catalog') }}">Chọn món ngay <x-icon name="arrow"/></a></div>
<ol class="guide-steps">
<li><a href="{{ route('catalog') }}"><span class="guide-step-number" aria-hidden="true">01</span><div><h3>Tìm món hợp gu</h3><p>{{ ($shopContent['guide_step_1']??'') ?: 'Ghé thực đơn, xem ảnh và chọn món bạn thích.' }}</p></div><x-icon name="arrow"/></a></li>
<li><a href="{{ route('cart') }}"><span class="guide-step-number" aria-hidden="true">02</span><div><h3>Xem lại giỏ hàng</h3><p>{{ ($shopContent['guide_step_2']??'') ?: 'Chỉnh số lượng, kiểm tra món và tổng tiền trước khi đặt.' }}</p></div><x-icon name="arrow"/></a></li>
<li><a href="{{ route('orders') }}"><span class="guide-step-number" aria-hidden="true">03</span><div><h3>Đặt món & theo dõi</h3><p>{{ ($shopContent['guide_step_3']??'') ?: 'Điền thông tin nhận hàng. Xem lại đơn trong tài khoản của bạn.' }}</p></div><x-icon name="arrow"/></a></li>
</ol>
</section>
<section class="brand-faq" aria-labelledby="faq-title">
<div class="guide-faq-intro"><h2 id="faq-title">Hỏi đáp về đặt hàng</h2><p>Chọn câu hỏi bên dưới để xem câu trả lời.</p></div>
<div class="brand-faq-list">
@if(!empty($shopContent['faq_question']) && !empty($shopContent['faq_answer']))<details name="home-order-faq"><summary><span>{{ $shopContent['faq_question'] }}</span><x-icon name="plus"/></summary><div class="guide-answer"><p style="white-space:pre-line">{{ $shopContent['faq_answer'] }}</p></div></details>@endif
<details name="home-order-faq"><summary><span>Tôi đăng ký và đăng nhập như thế nào?</span><x-icon name="plus"/></summary><div class="guide-answer"><p>Bạn cần đăng nhập trước khi thêm món vào giỏ và đặt hàng.</p><ol><li>Mở <strong>Đăng nhập</strong> ở đầu trang. Nếu chưa có tài khoản, chọn tab <strong>Đăng ký</strong>.</li><li>Điền tên đăng nhập, email, mật khẩu và nhập lại mật khẩu theo yêu cầu trên form, rồi bấm <strong>Gửi mã xác nhận</strong>.</li><li>Mở email của Bếp Sớm, lấy mã xác nhận 6 chữ số và nhập ngay trong phần xác nhận trên trang đăng ký, rồi bấm <strong>Xác nhận và tạo tài khoản</strong>.</li><li>Sau khi xác nhận thành công, đăng nhập bằng tên đăng nhập và mật khẩu để tiếp tục chọn món.</li></ol><p class="guide-answer-note">Chưa thấy email? Kiểm tra thư rác và địa chỉ email đã nhập. Khi nút Gửi lại mã hết thời gian chờ, bạn có thể yêu cầu mã mới.</p><a class="text-link" href="{{ route('register') }}">Mở trang đăng ký <x-icon name="arrow"/></a></div></details>
<details name="home-order-faq"><summary><span>Làm sao để chọn món và gửi đơn hàng?</span><x-icon name="plus"/></summary><div class="guide-answer"><ol><li>Đăng nhập, vào <strong>Thực đơn</strong> và chọn loại món bạn muốn xem.</li><li>Bấm vào món để xem ảnh, mô tả và giá. Chọn số lượng rồi bấm <strong>Thêm vào giỏ hàng</strong>. Bạn có thể tiếp tục chọn món khác.</li><li>Bấm biểu tượng túi hàng ở đầu trang để mở giỏ. Kiểm tra món, số lượng và <strong>Tổng đơn hàng</strong>.</li><li>Trong phần <strong>Thông tin nhận hàng</strong>, điền họ tên, số điện thoại, địa chỉ và email của người nhận.</li><li>Kiểm tra lại thông tin rồi bấm <strong>Đặt hàng</strong>. Nếu trả trước, xem hướng dẫn chuyển khoản. Bạn có thể tra cứu mã đơn trong mục Đơn hàng.</li></ol><a class="text-link" href="{{ route('catalog') }}">Bắt đầu chọn món <x-icon name="arrow"/></a></div></details>
<details name="home-order-faq"><summary><span>Tôi muốn đổi số lượng hoặc bỏ món thì làm thế nào?</span><x-icon name="plus"/></summary><div class="guide-answer"><ol><li>Mở giỏ bằng biểu tượng túi hàng ở đầu trang.</li><li>Dùng nút <strong>+</strong>, <strong>−</strong> hoặc nhập số lượng ở từng món. Chờ thông báo <strong>Đã cập nhật số lượng</strong> và kiểm tra lại tổng tiền. Nếu báo chưa lưu được, bấm <strong>Thử lại</strong>.</li><li>Muốn xóa một món, bấm <strong>Bỏ món</strong> dưới tên món. Muốn bỏ tất cả, bấm <strong>Xóa giỏ hàng</strong> rồi xác nhận.</li></ol><p class="guide-answer-note">Các thao tác này áp dụng trước khi gửi đơn. Nếu đã đặt hàng, xem hướng dẫn hủy đơn bên dưới.</p><a class="text-link" href="{{ route('cart') }}">Mở giỏ hàng <x-icon name="arrow"/></a></div></details>
<details name="home-order-faq"><summary><span>Tôi thanh toán bằng cách nào, vào lúc nào?</span><x-icon name="plus"/></summary><div class="guide-answer"><ol><li>Giỏ hàng chọn sẵn <strong>Thanh toán trước</strong>. Bạn có thể đổi sang thanh toán khi nhận hàng (COD).</li><li>Kiểm tra tổng thanh toán và bấm Đặt hàng. Nếu chuyển khoản, mở hướng dẫn của đơn và ghi đúng nội dung chuyển tiền.</li><li>Bạn có thể xem tình trạng thu tiền trong Tài khoản của tôi → Đơn hàng.</li></ol></div></details>
<details name="home-order-faq"><summary><span>Sau khi đặt, tôi xem lại đơn hàng ở đâu?</span><x-icon name="plus"/></summary><div class="guide-answer"><ol><li>Đăng nhập bằng tài khoản đã dùng để đặt món.</li><li>Mở mục <strong>Đơn hàng</strong> trên thanh điều hướng. Trên điện thoại, bấm nút menu để tìm mục này.</li><li>Tìm theo mã <strong>Đơn hàng #…</strong>. Trong mỗi đơn, bạn có thể xem món, số lượng, tổng tiền và thông tin người nhận.</li></ol><p class="guide-answer-note">Nếu cần trao đổi về đơn, bấm Liên hệ người bán ở cuối đơn và ghi rõ mã đơn trong lời nhắn.</p><a class="text-link" href="{{ route('orders') }}">Xem đơn hàng của tôi <x-icon name="arrow"/></a></div></details>
<details name="home-order-faq"><summary><span>Tôi cần hủy đơn đã đặt thì làm thế nào?</span><x-icon name="plus"/></summary><div class="guide-answer"><ol><li>Đăng nhập, mở <strong>Đơn hàng</strong> và tìm đúng mã đơn muốn hủy.</li><li>Kiểm tra lại món và thông tin người nhận để tránh chọn nhầm đơn.</li><li>Bấm <strong>Hủy đơn hàng</strong> ở cuối đơn, rồi xác nhận trong hộp thoại. Chỉ xác nhận khi bạn chắc chắn muốn hủy.</li><li>Chỉ đơn chờ xác nhận mới tự hủy được. Sau khi hủy, đơn vẫn hiển thị với trạng thái Đã hủy để bạn xem lại. Nếu muốn đặt lại, bạn cần chọn món và gửi đơn mới.</li></ol><p class="guide-answer-note">Nếu chỉ muốn trao đổi hoặc sửa thông tin đơn, chọn Liên hệ người bán và gửi kèm mã đơn.</p><a class="text-link" href="{{ route('orders') }}">Mở đơn hàng để kiểm tra <x-icon name="arrow"/></a></div></details>
</div>
<div class="guide-faq-support"><p>Chưa tìm được câu trả lời bạn cần?</p><a class="text-link" href="{{ route('contact') }}">Liên hệ Bếp Sớm <x-icon name="arrow"/></a></div>
</section>
</div>
<section class="brand-contact" aria-labelledby="contact-invite-title"><div class="container brand-contact-box"><div class="brand-contact-image"><img src="{{ asset('brand/brand-hero.webp') }}" alt="Một góc bánh và cà phê của Bếp Sớm" width="700" height="500" loading="lazy"></div><div class="brand-contact-copy"><h2 id="contact-invite-title">Vẫn đang phân vân?<br><em>Nhắn Bếp Sớm nhé.</em></h2><p>{{ ($shopContent['contact_text']??'') ?: 'Bạn thích vị mặn hay ngọt? Cùng Bếp Sớm tìm món hợp gu.' }}</p><a class="button button-dark" href="{{ route('contact') }}">Gửi lời nhắn <x-icon name="arrow"/></a></div></div></section>
@endsection
