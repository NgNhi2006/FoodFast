@extends('layouts.store')

@push('head')
<link rel="stylesheet" href="{{ asset('css/account-dashboard.css') }}?v={{ filemtime(public_path('css/account-dashboard.css')) }}">
@endpush

@section('content')
<div class="account-dashboard">
    <div class="container account-dashboard-inner">
        <nav class="account-trail" aria-label="Đường dẫn">
            <a href="{{ route('home') }}">Trang chủ</a>
            <x-icon name="chevron-right"/>
            @if(request()->routeIs('account.profile'))
                <span aria-current="page">Tài khoản của tôi</span>
            @else
                <a href="{{ route('account.profile') }}">Tài khoản của tôi</a>
                <x-icon name="chevron-right"/>
                <span aria-current="page">Chỉnh sửa hồ sơ</span>
            @endif
        </nav>
        <div class="account-dashboard-grid">
            <nav class="account-sidebar" aria-label="Điều hướng tài khoản">
                <a href="{{ route('account.profile') }}" @if(request()->routeIs('account.profile')) aria-current="page" @endif>
                    <x-icon name="grid"/> Tổng quan
                </a>
                <a href="{{ route('orders') }}"><x-icon name="box"/> Đơn hàng</a>
                <a href="{{ route('account.profile.edit') }}#dia-chi"><x-icon name="pin"/> Địa chỉ giao hàng</a>
                <a href="{{ route('account.profile.edit') }}" @if(request()->routeIs('account.profile.edit')) aria-current="page" @endif>
                    <x-icon name="user"/> Hồ sơ và bảo mật
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><x-icon name="sign-out"/> Đăng xuất</button>
                </form>
            </nav>

            <div class="account-dashboard-content">
                @yield('account-content')
            </div>

            <aside class="account-support" aria-label="Hỗ trợ">
                <strong><x-icon name="headphones"/> Cần hỗ trợ?</strong>
                <a href="{{ route('contact') }}">Liên hệ Bếp Sớm <x-icon name="arrow"/></a>
            </aside>
        </div>
    </div>
</div>
@endsection
