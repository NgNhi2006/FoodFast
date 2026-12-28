@php($accountFormPage=isset($register)&&is_bool($register))
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Bếp Sớm · Chọn món bạn thích')</title>
<meta name="description" content="Khám phá thực đơn Bếp Sớm, chọn món yêu thích và đặt hàng.">
<link rel="icon" href="{{ asset('brand/favicon-bep-som.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/font.css') }}?v={{ filemtime(public_path('css/font.css')) }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/refinement.css') }}">
<link rel="stylesheet" href="{{ asset('css/warm-menu.css') }}">
<link rel="stylesheet" href="{{ asset('css/brand-story.css') }}">
<link rel="stylesheet" href="{{ asset('css/product-gallery.css') }}?v={{ filemtime(public_path('css/product-gallery.css')) }}">
<script defer src="{{ asset('js/product-gallery.js') }}?v={{ filemtime(public_path('js/product-gallery.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/add-to-cart.css') }}?v={{ filemtime(public_path('css/add-to-cart.css')) }}">
<script defer src="{{ asset('js/add-to-cart.js') }}?v={{ filemtime(public_path('js/add-to-cart.js')) }}"></script>
@if(request()->routeIs('cart'))
<link rel="stylesheet" href="{{ asset('css/account-dashboard.css') }}?v={{ filemtime(public_path('css/account-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/cart.css') }}?v={{ filemtime(public_path('css/cart.css')) }}">
<script defer src="{{ asset('js/cart.js') }}?v={{ filemtime(public_path('js/cart.js')) }}"></script>
@endif
@if($accountFormPage)
<link rel="stylesheet" href="{{ asset('css/account.css') }}?v={{ filemtime(public_path('css/account.css')) }}">
<script defer src="{{ asset('js/registration.js') }}?v={{ filemtime(public_path('js/registration.js')) }}"></script>
@endif
<link rel="stylesheet" href="{{ asset('css/typography.css') }}?v={{ filemtime(public_path('css/typography.css')) }}">
@stack('head')
<link rel="stylesheet" href="{{ asset('css/store-motion.css') }}?v={{ filemtime(public_path('css/store-motion.css')) }}">
@if(request()->routeIs('catalog','product'))
@verbatim
<style media="(prefers-reduced-motion: no-preference)">
    @view-transition { navigation: auto; }
</style>
@endverbatim
@endif
</head>
<body class="storefront">
<a class="skip-link" href="#main">Đến nội dung chính</a>
<header class="site-header">
<div class="container header-inner">
<a class="brand brand-lockup" href="{{ route('home') }}" aria-label="Bếp Sớm, trang chủ">@include('partials.brand')</a>
<button class="icon-button menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu"/><x-icon name="close"/></button>
<nav class="main-nav" id="main-nav" aria-label="Điều hướng chính">
<a @class(['active'=>request()->routeIs('home')]) href="{{ route('home') }}">Trang chủ</a>
<a @class(['active'=>request()->routeIs('catalog','product')]) href="{{ route('catalog') }}">Thực đơn</a>
<a @class(['active'=>request()->routeIs('about')]) href="{{ route('about') }}">Giới thiệu</a>
<a @class(['active'=>request()->routeIs('news','news.article') || request()->is('tin-tuc','tin-tuc/*','tintuc.php')]) href="{{ route('news') }}">Chuyện Bếp Sớm</a>
<a @class(['active'=>request()->routeIs('contact')]) href="{{ route('contact') }}">Liên hệ</a>
@if(session('user'))<a @class(['active'=>request()->routeIs('orders','orders.legacy')]) href="{{ route('orders') }}">Đơn hàng</a>@endif
</nav>
<div class="header-actions">
@if(session('user'))
<details class="account-menu"><summary>
@if($currentAccount?->avatar_path)
<img class="header-avatar" src="{{ route('account.avatar') }}" alt="" width="28" height="28">
@else
<x-icon name="user"/>
@endif
<span>{{ session('user') }}</span></summary><div>
<a href="{{ route('account.profile') }}" @if(request()->routeIs('account.profile')) aria-current="page" @endif>Tài khoản của tôi</a>
@if($currentAccount?->isAdmin())<a href="{{ route('admin') }}">Quản trị</a>@endif
<a href="{{ route('account.security') }}">Bảo mật tài khoản</a>
<form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Đăng xuất</button></form>
</div></details>
@else<a class="login-link" href="{{ route('login') }}"><x-icon name="user"/><span>Đăng nhập</span></a>@endif
<a class="cart-link" href="{{ route('cart') }}" aria-label="Giỏ hàng, {{ array_sum(array_column(session('cart',[]),'quantity')) }} món"><x-icon name="bag"/><span class="cart-count">{{ array_sum(array_column(session('cart',[]),'quantity')) }}</span></a>
</div></div>
</header>
<main id="main">
@if(session('auth_toast'))
<div class="container auth-toast-anchor" data-auth-toast>
    <div class="auth-toast" role="status"><x-icon name="check"/><span>{{ session('auth_toast') }}</span></div>
</div>
@endif
@unless($accountFormPage)@include('partials.messages')@endunless
@if(request()->attributes->get('content_preview'))<div class="container notice" role="status">Đang xem trước bản nháp. Nội dung này chưa được xuất bản.</div>@endif
@if($shopOperations['paused']??false)<div class="container notice" role="status">Bếp đang tạm dừng nhận đơn mới. Bạn vẫn có thể xem thực đơn.</div>@endif
@yield('content')
</main>
<div class="cart-notice" data-cart-notice data-cart-url="{{ route('cart') }}" data-login-url="{{ route('login') }}" role="region" aria-label="Thông báo giỏ hàng" hidden>
<span class="cart-notice-icon" aria-hidden="true"><x-icon name="bag"/></span><div class="cart-notice-copy"><strong data-cart-notice-title></strong><p data-cart-notice-message role="status" aria-live="polite" aria-atomic="true"></p><a data-cart-notice-link href="{{ route('cart') }}">Xem giỏ hàng <x-icon name="arrow"/></a></div><button type="button" data-cart-notice-close aria-label="Đóng thông báo"><x-icon name="close"/></button>
</div>
@if($accountFormPage)
<footer class="account-footer container"><span>© {{ date('Y') }} Bếp Sớm</span><a href="{{ route('catalog') }}">Trở về thực đơn <x-icon name="arrow"/></a></footer>
@else
<footer class="site-footer">
<div class="container footer-main">
<div><a class="brand brand-lockup footer-brand" href="{{ route('home') }}" aria-label="Bếp Sớm, trang chủ">@include('partials.brand')</a><p>@if(!empty($shopContent['footer_text'])){{ $shopContent['footer_text'] }}@else Chọn món bạn thích. <br>Đặt hàng theo cách của bạn.@endif</p></div>
<div><h2>Khám phá</h2><a href="{{ route('catalog') }}">Thực đơn</a><a href="{{ route('news') }}">Chuyện Bếp Sớm</a><a href="{{ route('about') }}">Giới thiệu</a></div>
<div><h2>Tài khoản</h2><a href="{{ route('orders') }}">Đơn hàng của tôi</a><a href="{{ route('cart') }}">Giỏ hàng</a><a href="{{ route('contact') }}">Liên hệ cửa hàng</a></div>
<div class="footer-action"><h2>Hôm nay ăn gì?</h2><p>Thực đơn Bếp Sớm đang chờ bạn.</p><a class="button button-light" href="{{ route('catalog') }}">Chọn món <x-icon name="arrow"/></a></div>
</div>
<div class="container footer-bottom"><span>© {{ date('Y') }} Bếp Sớm</span><span>Thực đơn · Giỏ hàng · Đặt hàng</span></div>
</footer>
@endif
</body></html>
