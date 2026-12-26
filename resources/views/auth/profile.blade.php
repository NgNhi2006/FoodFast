@extends('auth.account-layout')
@section('title', 'Tài khoản của tôi · Bếp Sớm')

@section('account-content')
<header class="account-welcome">
    <div>
        <h1>Chào {{ $account->hoten ?: $account->tendangnhap }}!</h1>
        <p>Xem đơn gần nhất và cập nhật thông tin nhận hàng.</p>
    </div>
    <img src="{{ asset('brand/account-pastry-box.webp') }}" alt="" width="520" height="475" decoding="async">
</header>

<section class="account-dashboard-section" aria-labelledby="latest-order-title">
    <div class="account-section-heading">
        <h2 id="latest-order-title">Đơn gần nhất</h2>
        @if($latestOrder)
            <a href="{{ route('orders') }}">Xem tất cả đơn <x-icon name="arrow"/></a>
        @endif
    </div>
    @if($latestOrder)
        @php
            $orderCode = \App\Support\OrderOperations::orderCode($latestOrder);
            $statusTone = match ($latestOrder->status) {
                'completed' => 'complete',
                'cancelled', 'rejected' => 'closed',
                default => 'active',
            };
            $itemNames = $latestItems->take(2)->pluck('tensp')->implode(', ');
        @endphp
        <article class="account-latest-order">
            <header class="account-order-head">
                <span class="account-tile-icon"><x-icon name="box"/></span>
                <div class="account-order-reference">
                    <h3>{{ $orderCode }}</h3>
                    <p>
                        @if($latestOrder->created_at){{ \App\Support\ShopSettings::time($latestOrder->created_at, 'd/m/Y') }} · @endif
                        {{ $latestItems->sum('soluong') }} phần · {{ number_format($latestOrder->total * 1000, 0, ',', '.') }}đ
                    </p>
                </div>
                <span class="account-order-status account-order-status--{{ $statusTone }}">{{ \App\Support\OrderOperations::STATUSES[$latestOrder->status] ?? 'Chưa phân loại' }}</span>
            </header>
            <div class="account-order-bottom">
                <div>
                    <strong>{{ \App\Support\OrderOperations::PAYMENTS[$latestOrder->payment_status] ?? 'Chưa đối soát' }}</strong>
                    @if($itemNames)
                        <p>
                            {{ $itemNames }}
                            @if($latestItems->count() > 2)
                                và {{ $latestItems->count() - 2 }} món khác
                            @endif
                        </p>
                    @endif
                </div>
                <a class="button button-dark account-action" href="{{ route('orders') }}#don-{{ $latestOrder->id }}">Xem chi tiết <x-icon name="arrow"/></a>
            </div>
        </article>
    @else
        <div class="account-latest-order account-empty-order">
            <span class="account-tile-icon"><x-icon name="box"/></span>
            <div><h3>Bạn chưa có đơn hàng</h3><p>Đơn bạn đặt sẽ xuất hiện ở đây.</p></div>
            <a class="button button-dark account-action" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a>
        </div>
    @endif
</section>

<section class="account-dashboard-section" aria-labelledby="account-shortcuts-title">
    <div class="account-section-heading"><h2 id="account-shortcuts-title">Quản lý tài khoản</h2></div>
    <div class="account-shortcuts">
        <a class="account-shortcut" href="{{ route('account.profile.edit') }}#dia-chi">
            <span class="account-tile-icon"><x-icon name="pin"/></span>
            <span class="account-shortcut-text">
                <strong>Địa chỉ mặc định</strong>
                <span>{{ $account->default_address ?: 'Thêm địa chỉ để tự điền khi đặt món.' }}</span>
            </span>
            <x-icon name="chevron-right"/>
        </a>
        <a class="account-shortcut" href="{{ route('account.profile.edit') }}">
            <span class="account-tile-icon"><x-icon name="user"/></span>
            <span class="account-shortcut-text">
                <strong>Hồ sơ và bảo mật</strong>
                <span>Cập nhật tên, số điện thoại và bảo mật.</span>
            </span>
            <x-icon name="chevron-right"/>
        </a>
    </div>
</section>
@endsection
