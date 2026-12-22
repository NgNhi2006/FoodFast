from pathlib import Path
root=Path(r'D:\Website\FoodFastV2')
def put(path,content):
 p=root/path;p.parent.mkdir(parents=True,exist_ok=True);p.write_text(content.lstrip('\n'),encoding='utf-8')
put('.impeccable/surfaces/store.md','''# Storefront and management
Mode: Operate. User explicitly delegates the complete design direction.
Audience: Vietnamese customers choosing meals on phones, and shop staff managing existing data.
Grounded directions considered: menu board, cafe receipt, lunch counter, recipe index, takeaway packaging, photographic food menu, supermarket shelf. Assignment: 6.
## Direction contract
THESIS: A photographic food menu keeps the meals and their prices at the center of ordering.
OWN-WORLD: FoodFast orange, dark brown text, white and pale peach surfaces, Familjen Grotesk, rectangular photographs and quiet 14px-radius controls.
STORY: Browse the real menu, open a meal, sign in, add portions, review the order and submit delivery details; staff use the same six management groups.
FIRST VIEWPORT: A compact navigation, large left-aligned meal invitation, an existing burger photograph on the right, then visible category controls and product photographs. Cart access remains in the header.
FORM: photographic food menu, position 6; seed:1bbc1979d65ad21a. Interaction: selecting a thumbnail changes the large product image. Reduced motion disables image transition.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
''')
put('resources/views/components/icon.blade.php',r'''
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
@switch($name)
@case('bag')<path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 7V6a4 4 0 0 1 8 0v1"/>@break
@case('search')<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>@break
@case('arrow')<path d="M4 12h16m-6-6 6 6-6 6"/>@break
@case('user')<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@break
@case('plus')<path d="M12 5v14M5 12h14"/>@break
@case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
@case('close')<path d="m6 6 12 12M6 18 18 6"/>@break
@case('box')<path d="m3 7 9-4 9 4v10l-9 4-9-4V7Zm0 0 9 4 9-4M12 11v10"/>@break
@case('check')<path d="m5 12 4 4L19 6"/>@break
@default<path d="M4 5h16v14H4zM8 9h8M8 13h5"/>
@endswitch
</svg>
''')
put('resources/views/layouts/store.blade.php',r'''
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','FoodFast · Chọn món bạn thích')</title>
<meta name="description" content="Khám phá thực đơn FoodFast, chọn món yêu thích và đặt hàng.">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/font.css') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<a class="skip-link" href="#main">Đến nội dung chính</a>
<header class="site-header">
<div class="container header-inner">
<a class="brand" href="{{ route('home') }}" aria-label="FoodFast, trang chủ"><img src="{{ asset('assetss/images/logo1.png') }}" alt="FoodFast" width="166" height="30"></a>
<button class="icon-button menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu"/></button>
<nav class="main-nav" id="main-nav" aria-label="Điều hướng chính">
<a @class(['active'=>request()->routeIs('home')]) href="{{ route('home') }}">Trang chủ</a>
<a @class(['active'=>request()->routeIs('catalog','product')]) href="{{ route('catalog') }}">Thực đơn</a>
<a @class(['active'=>request()->routeIs('news')]) href="{{ route('news') }}">Tin tức</a>
<a @class(['active'=>request()->routeIs('contact')]) href="{{ route('contact') }}">Liên hệ</a>
@if(session('user'))<a href="{{ route('orders') }}">Đơn hàng</a>@endif
</nav>
<div class="header-actions">
@if(session('user'))
<details class="account-menu"><summary><x-icon name="user"/><span>{{ session('user') }}</span></summary><div>
<a href="{{ route('orders') }}">Đơn hàng của tôi</a><a href="{{ route('admin') }}">Quản trị</a>
<form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Đăng xuất</button></form>
</div></details>
@else<a class="login-link" href="{{ route('login') }}"><x-icon name="user"/><span>Đăng nhập</span></a>@endif
<a class="cart-link" href="{{ route('cart') }}" aria-label="Giỏ hàng, {{ array_sum(array_column(session('cart',[]),'quantity')) }} món"><x-icon name="bag"/><span class="cart-count">{{ array_sum(array_column(session('cart',[]),'quantity')) }}</span></a>
</div></div>
</header>
<main id="main">
@include('partials.messages')
@yield('content')
</main>
<footer class="site-footer">
<div class="container footer-main">
<div><a class="brand footer-brand" href="{{ route('home') }}">FoodFast<span>.</span></a><p>Chọn món bạn thích.<br>Đặt hàng theo cách của bạn.</p></div>
<div><h2>Khám phá</h2><a href="{{ route('catalog') }}">Thực đơn</a><a href="{{ route('news') }}">Tin tức</a><a href="{{ route('about') }}">Giới thiệu</a></div>
<div><h2>Tài khoản</h2><a href="{{ route('orders') }}">Đơn hàng của tôi</a><a href="{{ route('cart') }}">Giỏ hàng</a><a href="{{ route('contact') }}">Liên hệ cửa hàng</a></div>
<div class="footer-action"><h2>Hôm nay ăn gì?</h2><p>Thực đơn FoodFast đang chờ bạn.</p><a class="button button-light" href="{{ route('catalog') }}">Chọn món <x-icon name="arrow"/></a></div>
</div>
<div class="container footer-bottom"><span>© {{ date('Y') }} FoodFast</span><span>Thực đơn · Giỏ hàng · Đặt hàng</span></div>
</footer>
</body></html>
''')
put('resources/views/partials/messages.blade.php',r'''
@if(session('success') || session('error') || $errors->any())
<div class="container messages" aria-live="polite">
@if(session('success'))<div class="notice success"><x-icon name="check"/><span>{{ session('success') }}</span></div>@endif
@if(session('error'))<div class="notice error">{{ session('error') }}</div>@endif
@if($errors->any())<div class="notice error"><div><strong>Kiểm tra lại thông tin</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
</div>
@endif
''')
put('resources/views/partials/product.blade.php',r'''
<article class="product-card">
<a class="product-photo" href="{{ route('product',$product->masp) }}"><img src="{{ asset('upload/'.$product->img1) }}" alt="{{ $product->tensp }}" loading="lazy" width="540" height="360"></a>
<div class="product-info">
<a class="product-name" href="{{ route('product',$product->masp) }}">{{ $product->tensp }}</a>
<div class="product-bottom"><div class="prices"><strong>{{ number_format($product->dongiamoi*1000,0,',','.') }}<small>đ</small></strong>@if($product->dongiacu>$product->dongiamoi)<del>{{ number_format($product->dongiacu*1000,0,',','.') }}đ</del>@endif</div>
<form method="post" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="masp" value="{{ $product->masp }}"><input type="hidden" name="soluong" value="1"><button class="add-button" type="submit" aria-label="Thêm {{ $product->tensp }} vào giỏ hàng"><x-icon name="plus"/></button></form>
</div></div>
</article>
''')
put('resources/views/store/home.blade.php',r'''
@extends('layouts.store')
@section('content')
<section class="hero">
<div class="container hero-grid">
<div class="hero-copy"><h1>Bữa ngon,<br><span>chọn ngay.</span></h1><p>Từ burger đến món ăn vặt, khám phá thực đơn FoodFast và tìm món hợp với bạn.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a><a class="hero-secondary" href="#menu">Xem món hôm nay</a></div>
<div class="hero-photo"><img src="{{ asset('upload/a1.jpg') }}" alt="Burger FoodFast với thịt bò, phô mai và rau xanh" width="540" height="360" fetchpriority="high"><div class="photo-caption"><span>FoodFast</span><span>Burger & những món bạn thích</span></div></div>
</div>
</section>
<section class="menu-section container" id="menu">
<div class="section-heading"><div><h2>Bạn muốn ăn gì?</h2><p>Chọn món theo nhóm yêu thích.</p></div><a class="text-link" href="{{ route('catalog') }}">Toàn bộ thực đơn <x-icon name="arrow"/></a></div>
<div class="category-list"><a class="category-chip selected" href="{{ route('catalog') }}">Tất cả món</a>@foreach($categories as $category)<a class="category-chip" href="{{ route('catalog',['nhom_id'=>$category->id]) }}">{{ $category->tennhom }}</a>@endforeach</div>
<div class="product-grid">@foreach($products as $product)@include('partials.product')@endforeach</div>
</section>
<section class="feature-strip container"><div class="feature-picture"><img src="{{ asset('upload/a3.jpg') }}" alt="Burger trong thực đơn FoodFast" loading="lazy" width="540" height="360"></div><div class="feature-copy"><h2>Một chiếc burger.<br>Đúng món bạn thích.</h2><p>Xem từng món, chọn số lượng và thêm vào giỏ. Mọi lựa chọn đều nằm trong tay bạn.</p><a class="button button-dark" href="{{ route('catalog') }}">Chọn món của bạn <x-icon name="arrow"/></a></div></section>
<section class="container menu-section"><div class="section-heading"><div><h2>Thêm món, thêm lựa chọn.</h2><p>Khám phá những món khác trong thực đơn.</p></div><a class="text-link" href="{{ route('catalog') }}">Xem tất cả <x-icon name="arrow"/></a></div><div class="product-grid">@foreach($hot->take(4) as $product)@include('partials.product')@endforeach</div></section>
<section class="contact-band"><div class="container"><h2>Cần trao đổi với FoodFast?</h2><a class="button button-light" href="{{ route('contact') }}">Gửi liên hệ <x-icon name="arrow"/></a></div></section>
@endsection
''')
put('resources/views/store/catalog.blade.php',r'''
@extends('layouts.store')
@section('title','Thực đơn · FoodFast')
@section('content')
<div class="container page-section">
<div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Thực đơn</a><h1>Chọn món bạn thích.</h1><p>{{ $products->count() }} món trong thực đơn{{ $search!==''?' cho “'.$search.'”':'' }}.</p></div>
<form class="search-form" method="get" action="{{ route('catalog') }}"><label class="sr-only" for="search">Tìm tên món</label><input id="search" type="search" name="timkiem" placeholder="Tìm món bạn muốn ăn…" value="{{ $search }}">@if($selectedCategory)<input type="hidden" name="nhom_id" value="{{ $selectedCategory }}">@endif<button class="icon-button" aria-label="Tìm kiếm"><x-icon name="search"/></button></form></div>
<div class="category-list"><a @class(['category-chip','selected'=>!$selectedCategory]) href="{{ route('catalog',['timkiem'=>$search]) }}">Tất cả món</a>@foreach($groups as $group)<a @class(['category-chip','selected'=>(string)$selectedCategory===(string)$group->id]) href="{{ route('catalog',['nhom_id'=>$group->id,'timkiem'=>$search]) }}">{{ $group->tennhom }}</a>@endforeach</div>
@if($products->isEmpty())<div class="empty-state"><x-icon name="search"/><h2>Chưa tìm thấy món phù hợp.</h2><p>Thử tên món khác hoặc xem lại toàn bộ thực đơn.</p><a class="button button-dark" href="{{ route('catalog') }}">Xem tất cả món</a></div>@else<div class="product-grid">@foreach($products as $product)@include('partials.product')@endforeach</div>@endif
</div>
@endsection
''')
put('resources/views/store/detail.blade.php',r'''
@extends('layouts.store')
@section('title',$product->tensp.' · FoodFast')
@section('content')
<div class="container page-section">
<a class="breadcrumb" href="{{ route('catalog') }}">Thực đơn / {{ $product->tensp }}</a>
<div class="detail-grid">
<div class="gallery"><img id="main-product-image" class="detail-image" src="{{ asset('upload/'.$product->img1) }}" alt="{{ $product->tensp }}" width="700" height="540">
<div class="thumbnails">@foreach(['img1','img2','img3','img4'] as $field)@if($product->$field)<button type="button" data-gallery="{{ asset('upload/'.$product->$field) }}" aria-label="Xem ảnh {{ $loop->iteration }} của {{ $product->tensp }}" aria-pressed="{{ $loop->first?'true':'false' }}"><img src="{{ asset('upload/'.$product->$field) }}" alt="" width="90" height="70"></button>@endif @endforeach</div></div>
<div class="detail-copy"><span class="category-label">{{ $product->category?->tennhom }}</span><h1>{{ $product->tensp }}</h1><div class="prices large"><strong>{{ number_format($product->dongiamoi*1000,0,',','.') }}đ</strong>@if($product->dongiacu>$product->dongiamoi)<del>{{ number_format($product->dongiacu*1000,0,',','.') }}đ</del>@endif</div>
<p class="detail-description">{{ $product->mota }}</p>
<form class="add-cart-form" method="post" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="masp" value="{{ $product->masp }}"><label for="quantity">Số lượng</label><div class="add-cart-controls"><div class="quantity-control"><button type="button" data-step="-1" aria-label="Giảm số lượng">−</button><input id="quantity" name="soluong" type="number" min="1" max="999" value="1" required><button type="button" data-step="1" aria-label="Tăng số lượng">+</button></div><button class="button button-dark" type="submit"><x-icon name="bag"/>Thêm vào giỏ hàng</button></div></form>
<details class="product-details" open><summary>Thông tin sản phẩm</summary><dl>@foreach(['masp'=>'Mã sản phẩm','xuatxu'=>'Xuất xứ','ngaydang'=>'Ngày đăng','kichthuoc'=>'Kích thước','nguoidang'=>'Người đăng','giongloai'=>'Giống loại'] as $key=>$label)@if($product->$key)<div><dt>{{ $label }}</dt><dd>{{ $product->$key }}</dd></div>@endif @endforeach</dl></details>
</div></div>
<div class="detail-sections">@foreach(['ghichu'=>'Ghi chú','diemnoibat'=>'Điểm nổi bật','dieukienchamsoc'=>'Điều kiện chăm sóc','cachchamsoc'=>'Cách chăm sóc'] as $key=>$label)@if(trim($product->$key??''))<details><summary>{{ $label }}</summary><p>{{ $product->$key }}</p></details>@endif @endforeach</div>
@if($related->isNotEmpty())<div class="section-heading"><h2>Có thể bạn cũng thích</h2></div><div class="product-grid">@foreach($related as $product)@include('partials.product')@endforeach</div>@endif
</div>
@endsection
''')
put('resources/views/auth/form.blade.php',r'''
@extends('layouts.store')
@section('title',($register?'Đăng ký':'Đăng nhập').' · FoodFast')
@section('content')
<section class="container auth-layout">
<div class="auth-art"><img src="{{ asset('upload/a1.jpg') }}" alt="Burger trong thực đơn FoodFast" width="540" height="360"><div><h2>Món bạn thích,<br>đang chờ bạn.</h2><a href="{{ route('catalog') }}">Khám phá thực đơn <x-icon name="arrow"/></a></div></div>
<div class="auth-panel"><a class="breadcrumb" href="{{ route('home') }}">Trở về FoodFast</a><h1>{{ $register?'Tạo tài khoản.':'Chào mừng trở lại.' }}</h1><p>{{ $register?'Đăng ký để chọn món và theo dõi đơn hàng.':'Đăng nhập để tiếp tục đặt món.' }}</p>
<form class="form-stack" method="post" action="{{ route($register?'register.submit':'login.submit') }}">@csrf
<label for="username">Tên đăng nhập<input id="username" name="tendangnhap" maxlength="50" value="{{ old('tendangnhap') }}" autocomplete="username" required autofocus></label>
<label for="password">Mật khẩu<div class="password-field"><input id="password" name="matkhau" type="password" autocomplete="{{ $register?'new-password':'current-password' }}" maxlength="72" required><button type="button" data-password="password" aria-label="Hiện mật khẩu">Hiện</button></div></label>
@if($register)
<label for="fullname">Họ và tên<input id="fullname" name="hoten" value="{{ old('hoten') }}" autocomplete="name" maxlength="100"></label>
<label for="email">Email<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="100"></label>
<label class="checkbox-label"><input type="checkbox" name="enable" value="1" checked> Kích hoạt tài khoản</label>
@endif
<button class="button button-dark full" type="submit">{{ $register?'Đăng ký tài khoản':'Đăng nhập' }}<x-icon name="arrow"/></button>
</form><p class="auth-switch">{{ $register?'Đã có tài khoản?':'Chưa có tài khoản?' }} <a href="{{ route($register?'login':'register') }}">{{ $register?'Đăng nhập':'Đăng ký ngay' }}</a></p>
</div></section>
@endsection
''')
put('resources/views/store/cart.blade.php',r'''
@extends('layouts.store')
@section('title','Giỏ hàng · FoodFast')
@section('content')
<div class="container page-section"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('catalog') }}">Thực đơn / Giỏ hàng</a><h1>Giỏ hàng của bạn.</h1><p>Xem lại món và điền thông tin nhận hàng.</p></div><a class="text-link" href="{{ route('catalog') }}">Chọn thêm món <x-icon name="arrow"/></a></div>
@if(!$cart)<div class="empty-state"><x-icon name="bag"/><h2>Giỏ hàng đang trống.</h2><p>Tìm một món bạn thích để bắt đầu.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn</a></div>
@else
<div class="checkout-grid"><div class="cart-items">
@foreach($cart as $id=>$item)<article class="cart-row"><a href="{{ route('product',$id) }}"><img src="{{ asset('upload/'.$item['image']) }}" alt="{{ $item['name'] }}" width="140" height="110"></a><div class="cart-row-body"><a class="product-name" href="{{ route('product',$id) }}">{{ $item['name'] }}</a><p>{{ number_format($item['price']*1000,0,',','.') }}đ / phần</p><div class="cart-row-controls"><form class="quantity-update" method="post" action="{{ route('cart.update',$id) }}">@csrf<label class="sr-only" for="qty-{{ $id }}">Số lượng {{ $item['name'] }}</label><input id="qty-{{ $id }}" type="number" name="soluong" value="{{ $item['quantity'] }}" min="1" max="999" required><button class="text-button">Cập nhật</button></form><form method="post" action="{{ route('cart.remove',$id) }}">@csrf<button class="text-button danger">Xóa</button></form></div></div><strong class="cart-subtotal">{{ number_format($item['price']*$item['quantity']*1000,0,',','.') }}đ</strong></article>@endforeach
<div class="cart-total"><span>Tổng đơn hàng</span><strong>{{ number_format(array_sum(array_map(fn($i)=>$i['price']*$i['quantity']*1000,$cart)),0,',','.') }}đ</strong></div>
<form method="post" action="{{ route('cart.clear') }}" data-confirm="Xóa toàn bộ món trong giỏ hàng?">@csrf<button class="text-button danger">Xóa tất cả món</button></form>
</div>
<aside class="checkout-panel"><h2>Thông tin nhận hàng</h2><form class="form-stack" method="post" action="{{ route('checkout') }}" data-checkout>@csrf
<label for="hoten">Họ và tên<input id="hoten" name="hoten" value="{{ old('hoten',$account?->hoten?:session('user')) }}" autocomplete="name" maxlength="200" required></label>
<label for="dienthoai">Số điện thoại<input id="dienthoai" type="tel" name="dienthoai" value="{{ old('dienthoai') }}" autocomplete="tel" maxlength="50" required></label>
<label for="diachi">Địa chỉ nhận hàng<textarea id="diachi" name="diachi" autocomplete="street-address" maxlength="200" rows="2" required>{{ old('diachi') }}</textarea></label>
<label for="email">Email<input id="email" type="email" name="email" value="{{ old('email',$account?->email) }}" autocomplete="email" maxlength="100" required></label>
<div class="payment-note"><x-icon name="box"/><span>Thanh toán khi nhận hàng</span></div><button class="button button-dark full" type="submit">Đồng ý đặt hàng <x-icon name="arrow"/></button>
</form></aside></div>
@endif
</div>
@endsection
''')
put('resources/views/store/orders.blade.php',r'''
@extends('layouts.store')
@section('title','Đơn hàng của tôi · FoodFast')
@section('content')
<div class="container page-section narrow"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Tài khoản / Đơn hàng</a><h1>Đơn hàng của bạn.</h1><p>Xem món đã đặt và thông tin nhận hàng.</p></div></div>
@forelse($orders as $order)<article class="order-panel"><header><h2>Đơn hàng #{{ $order->id }}</h2><strong>{{ number_format($order->total*1000,0,',','.') }}đ</strong></header>
@foreach($items->get($order->id,collect()) as $item)<div class="order-item"><img src="{{ asset('upload/'.$item->img) }}" alt="{{ $item->tensp }}" width="80" height="64"><div><h3>{{ $item->tensp }}</h3><p>Số lượng: {{ $item->soluong }}</p></div><strong>{{ number_format($item->dongia*1000,0,',','.') }}đ</strong></div>@endforeach
<div class="order-address"><strong>{{ $order->name }}</strong><span>{{ $order->tel }} · {{ $order->email }}</span><span>{{ $order->address }}</span></div>
<footer><p>Đơn hàng sẽ được chuẩn bị và chuyển đi.</p><div><a class="text-link" href="{{ route('contact') }}">Liên hệ người bán</a><form method="post" action="{{ route('orders.cancel',$order->id) }}" data-confirm="Hủy đơn hàng #{{ $order->id }}?">@csrf<button class="button button-outline danger">Hủy đơn hàng</button></form></div></footer></article>
@empty<div class="empty-state"><x-icon name="box"/><h2>Bạn chưa có đơn hàng nào.</h2><p>Chọn món và đặt đơn đầu tiên của bạn.</p><a class="button button-dark" href="{{ route('catalog') }}">Khám phá thực đơn</a></div>@endforelse
</div>
@endsection
''')
put('resources/views/store/contact.blade.php',r'''
@extends('layouts.store')
@section('title','Liên hệ · FoodFast')
@section('content')
<section class="container page-section contact-layout"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Liên hệ</a><h1>FoodFast<br>lắng nghe bạn.</h1><p>Gửi câu hỏi hoặc góp ý cho cửa hàng qua biểu mẫu bên cạnh.</p><img class="contact-photo" src="{{ asset('upload/a3.jpg') }}" alt="Món ăn trong thực đơn FoodFast" width="540" height="360"></div>
<div class="form-panel"><h2>Gửi lời nhắn</h2><form class="form-stack" method="post" action="{{ route('contact.send') }}">@csrf<label for="hoten">Họ và tên<input id="hoten" name="hoten" maxlength="200" value="{{ old('hoten') }}" required autocomplete="name"></label><label for="sdt">Số điện thoại<input id="sdt" name="sdt" type="tel" value="{{ old('sdt') }}" pattern="[0-9]{9,10}" maxlength="10" required autocomplete="tel"></label><label for="email">Email<input id="email" name="email" type="email" maxlength="100" value="{{ old('email') }}" required autocomplete="email"></label><label for="noidung">Nội dung<textarea id="noidung" name="noidung" rows="5" maxlength="255" required>{{ old('noidung') }}</textarea></label><button class="button button-dark full" type="submit">Gửi liên hệ <x-icon name="arrow"/></button></form></div></section>
@endsection
''')
put('resources/views/store/news.blade.php',r'''
@extends('layouts.store')
@section('title','Tin tức và món ăn · FoodFast')
@section('content')
<section class="container page-section"><div class="page-heading"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Tin tức</a><h1>Câu chuyện từ thực đơn.</h1><p>Khám phá thêm thông tin về những món ăn tại FoodFast.</p></div></div><div class="news-grid">
@foreach($products as $product)<article class="news-item"><a href="{{ route('product',$product->masp) }}"><img src="{{ asset('upload/'.$product->img1) }}" alt="{{ $product->tensp }}" width="540" height="360" loading="lazy"></a><div><h2><a href="{{ route('product',$product->masp) }}">{{ $product->tensp }}</a></h2><p>{{ \Illuminate\Support\Str::limit($product->mota,180) }}</p><a class="text-link" href="{{ route('product',$product->masp) }}">Xem chi tiết <x-icon name="arrow"/></a></div></article>@endforeach
</div></section>
@endsection
''')
put('resources/views/store/about.blade.php',r'''
@extends('layouts.store')
@section('title','Giới thiệu · FoodFast')
@section('content')
<section class="container page-section"><div class="detail-grid"><div><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Giới thiệu</a><h1>FoodFast.<br>Món bạn thích.</h1><p class="lead">Khám phá thực đơn, chọn số lượng và đặt món ngay trên website.</p><p>Tài khoản giúp bạn xem lại các đơn đã đặt. Nếu cần trao đổi với cửa hàng, bạn có thể gửi liên hệ trực tiếp.</p><a class="button button-dark" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a></div><img class="about-photo" src="{{ asset('upload/a1.jpg') }}" alt="Burger FoodFast" width="540" height="360"></div></section>
@endsection
''')
put('public/favicon.svg','''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#e97524"/><path d="M20 14h29v9H30v8h16v9H30v13H20z" fill="white"/></svg>''')
put('public/js/app.js',r'''
document.querySelector('.menu-toggle')?.addEventListener('click',function(){
 const open=this.getAttribute('aria-expanded')!=='true';
 this.setAttribute('aria-expanded',String(open));
 document.querySelector('.main-nav').classList.toggle('is-open',open);
});
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'){
  const toggle=document.querySelector('.menu-toggle');
  if(toggle?.getAttribute('aria-expanded')==='true'){toggle.setAttribute('aria-expanded','false');document.querySelector('.main-nav').classList.remove('is-open');toggle.focus();}
  document.querySelectorAll('details.account-menu[open]').forEach(el=>el.removeAttribute('open'));
 }
});
document.querySelectorAll('[data-step]').forEach(button=>button.addEventListener('click',()=>{
 const input=button.parentElement.querySelector('input');
 input.value=Math.min(Number(input.max)||999,Math.max(Number(input.min)||1,(Number(input.value)||1)+Number(button.dataset.step)));
 input.dispatchEvent(new Event('change',{bubbles:true}));
}));
document.querySelectorAll('[data-gallery]').forEach(button=>button.addEventListener('click',()=>{
 const main=document.getElementById('main-product-image');
 main.src=button.dataset.gallery;
 document.querySelectorAll('[data-gallery]').forEach(el=>el.setAttribute('aria-pressed',String(el===button)));
}));
document.querySelectorAll('[data-password]').forEach(button=>button.addEventListener('click',()=>{
 const input=document.getElementById(button.dataset.password);
 const visible=input.type==='password';input.type=visible?'text':'password';
 button.textContent=visible?'Ẩn':'Hiện';button.setAttribute('aria-label',visible?'Ẩn mật khẩu':'Hiện mật khẩu');
}));
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{
 if(!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('form[data-checkout]').forEach(form=>form.addEventListener('submit',()=>{
 const button=form.querySelector('[type=submit]');button.disabled=true;button.textContent='Đang đặt hàng…';
}));
document.querySelector('[data-table-search]')?.addEventListener('input',function(){
 const search=this.value.trim().toLocaleLowerCase('vi');
 let visible=0;
 document.querySelectorAll('[data-table-row]').forEach(row=>{row.hidden=!row.textContent.toLocaleLowerCase('vi').includes(search);if(!row.hidden)visible++;});
 const count=document.querySelector('[data-visible-count]');if(count)count.textContent=visible;
});
''')
print('Storefront Blade templates and interactions created.')
