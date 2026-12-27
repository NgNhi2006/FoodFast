<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','Quản trị') · Bếp Sớm</title><link rel="icon" href="{{ asset('brand/favicon-bep-som.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/font.css') }}?v={{ filemtime(public_path('css/font.css')) }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"><script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script><link rel="stylesheet" href="{{ asset('css/refinement.css') }}">
<link rel="stylesheet" href="{{ asset('css/warm-menu.css') }}">
<link rel="stylesheet" href="{{ asset('css/brand-story.css') }}">
<link rel="stylesheet" href="{{ asset('css/typography.css') }}?v={{ filemtime(public_path('css/typography.css')) }}">
<link rel="stylesheet" href="{{ asset('css/operations.css') }}?v={{ filemtime(public_path('css/operations.css')) }}">
<script defer src="{{ asset('js/operations.js') }}?v={{ filemtime(public_path('js/operations.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/admin-catalog.css') }}?v={{ filemtime(public_path('css/admin-catalog.css')) }}">
<link rel="stylesheet" href="{{ asset('css/shift.css') }}?v={{ filemtime(public_path('css/shift.css')) }}">
@stack('head')
</head>
<body class="admin-body" data-ops-access="{{ json_encode(\App\Support\OperationsAccess::matrix($currentAccount)) }}"><a class="skip-link" href="#main">Đến nội dung chính</a><div class="admin-shell">
<aside class="admin-sidebar"><a class="brand brand-lockup" href="{{ route('admin') }}" aria-label="Bếp Sớm, trang quản trị">@include('partials.brand')</a><details class="ops-navigation" open><summary>Danh mục quản trị <x-icon name="list"/></summary><nav aria-label="Quản trị">
@foreach(\App\Support\OperationsAccess::groupedNavigation($currentAccount) as $groupTitle=>$groupItems)
<div class="admin-nav-group">
<span class="admin-nav-group-label">{{ $groupTitle }}</span>
@foreach($groupItems as $key=>$label)
<a @class(['admin-nav-link','active'=>($section??'')===$key]) @if(($section??'')===$key) aria-current="page" @endif href="{{ route('admin.index',$key) }}"><x-icon :name="match($key){'dashboard'=>'grid','orders'=>'receipt','kitchen'=>'flame','products'=>'bag','categories'=>'box','inventory'=>'list','customers'=>'user','promotions'=>'tag','payments'=>'credit','contacts'=>'headphones','reports'=>'chart','content'=>'file','media'=>'image','staff'=>'shield','settings'=>'settings','audit'=>'history',default=>'list'}"/><span>{{ $label }}</span></a>
@endforeach
</div>
@endforeach
</nav></details><div class="sidebar-bottom"><a href="{{ route('home') }}">Mở cửa hàng <x-icon name="arrow"/></a><small>{{ \App\Support\OperationsAccess::ROLES[\App\Support\OperationsAccess::role($currentAccount)] ?? '' }}</small></div></aside>
<div class="admin-workspace"><header class="admin-topbar"><nav aria-label="Đường dẫn"><a href="{{ route('admin') }}">Quản trị</a><span aria-hidden="true">/</span><span>{{ $title ?? 'Chỉnh sửa' }}</span></nav>@if(\App\Support\OperationsAccess::allows($currentAccount,'orders'))<form method="get" class="ops-global-search" action="{{ route('admin.index','orders') }}"><label class="sr-only" for="ops-global-q">Tìm đơn nhanh</label><input id="ops-global-q" name="q" type="search" maxlength="200" placeholder="Tìm đơn nhanh…"><button type="submit" class="icon-button" aria-label="Tìm đơn nhanh"><x-icon name="search"/></button></form>@endif<div class="admin-session"><details><summary>{{ session('user') }}</summary><div><a href="{{ route('account.security') }}">Bảo mật tài khoản</a><form method="post" action="{{ route('logout') }}">@csrf<button class="text-button" type="submit">Đăng xuất</button></form></div></details></div></header><main id="main" class="admin-main">@include('partials.messages')@yield('content')</main><footer class="admin-footer">Bếp Sớm · Quản lý cửa hàng <span>{{ now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · giờ Việt Nam</span></footer></div>
</div></body></html>
