<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Bếp Ấm · Chọn món bạn thích')</title>
<meta name="description" content="Khám phá thực đơn Bếp Ấm, chọn món yêu thích và đặt hàng.">
<link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/font.css') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script defer src="{{ asset('js/app.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/refinement.css') }}">
<link rel="stylesheet" href="{{ asset('css/warm-menu.css') }}">
<link rel="stylesheet" href="{{ asset('css/brand-story.css') }}">
<link rel="stylesheet" href="{{ asset('css/product-gallery.css') }}">
<script defer src="{{ asset('js/product-gallery.js') }}"></script>
</head>
<body>
<a class="skip-link" href="#main">Đến nội dung chính</a>
<header class="site-header">
<div class="container header-inner">
<a class="brand brand-lockup" href="{{ route('home') }}" aria-label="Bếp Ấm, trang chủ">@include('partials.brand')</a>
<button class="icon-button menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu"/></button>
<nav class="main-nav" id="main-nav" aria-label="Điều hướng chính">
<a @class(['active'=>request()->routeIs('home')]) href="{{ route('home') }}">Trang chủ</a>
<details class="menu-categories"><summary @class(['active'=>request()->routeIs('catalog','product')])>Thực đơn</summary><div><a href="{{ route('catalog') }}">Tất cả món</a>@foreach($categories as $menuCategory)<a href="{{ route('catalog',['nhom_id'=>$menuCategory->id]) }}">{{ $menuCategory->tennhom }}</a>@endforeach</div></details>
<a @class(['active'=>request()->routeIs('about')]) href="{{ route('about') }}">Giới thiệu</a>
<a @class(['active'=>request()->routeIs('news')]) href="{{ route('news') }}">Tin tức</a>
<a @class(['active'=>request()->routeIs('contact')]) href="{{ route('contact') }}">Liên hệ</a>
@if(session('user'))<a href="{{ route('orders') }}">Đơn hàng</a>@endif
</nav>
<div class="header-actions">
@if(session('user'))
<details class="account-menu"><summary><x-icon name="user"/><span>{{ session('user') }}</span></summary><div>
<a href="{{ route('orders') }}">Đơn hàng của tôi</a>@if($currentAccount?->isAdmin())<a href="{{ route('admin') }}">Quản trị</a>@endif
<a href="{{ route('account.security') }}">Bảo mật tài khoản</a>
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
<div><a class="brand brand-lockup footer-brand" href="{{ route('home') }}" aria-label="Bếp Ấm, trang chủ">@include('partials.brand')</a><p>Chọn món bạn thích. <br>Đặt hàng theo cách của bạn.</p></div>
<div><h2>Khám phá</h2><a href="{{ route('catalog') }}">Thực đơn</a><a href="{{ route('news') }}">Tin tức</a><a href="{{ route('about') }}">Giới thiệu</a></div>
<div><h2>Tài khoản</h2><a href="{{ route('orders') }}">Đơn hàng của tôi</a><a href="{{ route('cart') }}">Giỏ hàng</a><a href="{{ route('contact') }}">Liên hệ cửa hàng</a></div>
<div class="footer-action"><h2>Hôm nay ăn gì?</h2><p>Thực đơn Bếp Ấm đang chờ bạn.</p><a class="button button-light" href="{{ route('catalog') }}">Chọn món <x-icon name="arrow"/></a></div>
</div>
<div class="container footer-bottom"><span>© {{ date('Y') }} Bếp Ấm</span><span>Thực đơn · Giỏ hàng · Đặt hàng</span></div>
</footer>
</body></html>
