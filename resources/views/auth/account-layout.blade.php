@extends('layouts.store')
@push('head')
<link rel="stylesheet" href="{{ asset('css/account-dashboard.css') }}?v={{ filemtime(public_path('css/account-dashboard.css')) }}">
@if(request()->routeIs('orders','orders.legacy','account.security'))
<link rel="stylesheet" href="{{ asset('css/account-sections.css') }}?v={{ filemtime(public_path('css/account-sections.css')) }}">
@endif
@endpush

@section('content')
@php
    $sections = [
        ['account.profile', 'user', 'Hồ sơ', 'account.profile*'],
        ['account.addresses', 'pin', 'Địa chỉ', 'account.addresses'],
        ['account.security', 'shield', 'Bảo mật', 'account.security'],
        ['orders', 'receipt', 'Đơn hàng', 'orders*'],
    ];
@endphp
<div class="ac-page">
    <div class="container ac-layout">
        <aside class="ac-sidebar">
            <div class="ac-identity">
                @include('auth.avatar')
                <div><strong>{{ $account->hoten ?: $account->tendangnhap }}</strong>
                <a href="{{ route('account.profile.edit') }}">Sửa hồ sơ</a></div>
            </div>
            <a class="ac-title" href="{{ route('account.profile') }}">Tài khoản của tôi</a>
            <nav aria-label="Điều hướng tài khoản">
                @foreach($sections as [$route, $icon, $label, $pattern])
                    <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                        <x-icon :name="$icon"/>{{ $label }}
                    </a>
                @endforeach
            </nav>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button type="submit"><x-icon name="sign-out"/>Đăng xuất</button>
            </form>
        </aside>
        <div class="ac-content">@yield('account-content')</div>
    </div>
</div>
@endsection
