@extends('layouts.store')
@section('title', 'Thanh toán đơn #'.$order->id.' · Bếp Sớm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/payment.css') }}?v={{ filemtime(public_path('css/payment.css')) }}">
<script defer src="{{ asset('js/payment.js') }}?v={{ filemtime(public_path('js/payment.js')) }}"></script>
@endpush
@section('content')
@php($transferContent = 'BS'.$order->id)
@php($formattedRemaining = sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60))
<div class="container payment-page" data-payment-page data-status-url="{{ route('orders.payment-status', $order->id) }}" data-remaining="{{ $remainingSeconds }}" data-paid="{{ $isPaid ? '1' : '0' }}" data-cancelled="{{ $isCancelled ? '1' : '0' }}">
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('orders') }}">Đơn hàng</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Thanh toán #{{ $order->id }}</span>
    </nav>

    <section class="payment-card">
        <header class="payment-card-head">
            <div>
                <span class="payment-order-tag">Đơn hàng #{{ $order->id }}</span>
                <h1>{{ $isPaid ? 'Đã xác nhận thanh toán' : ($isCancelled ? 'Đơn hàng đã hủy' : 'Quét mã để thanh toán') }}</h1>
                <p data-payment-subtitle>
                    @if($isPaid)
                        Bếp Sớm đã nhận được thanh toán cho đơn #{{ $order->id }}.
                    @elseif($isCancelled)
                        Đơn hàng này đã bị hủy hoặc từ chối.
                    @else
                        {{ $method['title'] }} · vui lòng hoàn tất trong thời hạn 15 phút.
                    @endif
                </p>
            </div>
            <div @class(['payment-timer', 'is-warning' => !$isPaid && !$isCancelled && $remainingSeconds > 0 && $remainingSeconds <= 120, 'is-expired' => $isExpired]) data-payment-timer @if($isPaid || $isCancelled) hidden @endif role="timer" aria-live="off">
                <span>{{ $isExpired ? 'Đã hết hạn' : 'Còn lại' }}</span>
                <strong data-timer-display>{{ $formattedRemaining }}</strong>
            </div>
        </header>

        {{-- Paid / Confirmed State --}}
        <div class="payment-state-box is-paid" data-state-paid @if(!$isPaid) hidden @endif>
            <span class="payment-state-icon" aria-hidden="true"><x-icon name="check"/></span>
            <div>
                <strong>Thanh toán thành công!</strong>
                <p>Đã ghi nhận <strong data-paid-amount>{{ number_format($paidAmount > 0 ? $paidAmount : $totalAmount, 0, ',', '.') }}đ</strong> cho đơn hàng <strong>#{{ $order->id }}</strong>. Cửa hàng đang xử lý đơn của bạn.</p>
            </div>
            <a class="button button-dark" href="{{ route('orders') }}">Xem đơn hàng của tôi <x-icon name="arrow"/></a>
        </div>

        {{-- Expired Warning Banner --}}
        <div class="payment-state-box is-expired" data-state-expired @if(!$isExpired) hidden @endif role="alert">
            <span class="payment-state-icon" aria-hidden="true"><x-icon name="alert"/></span>
            <div>
                <strong>Đã hết thời gian thanh toán 15 phút</strong>
                <p>Nếu bạn đã chuyển khoản, hệ thống hoặc quản trị viên vẫn sẽ kiểm tra và xác nhận đơn. Hoặc bạn có thể liên hệ Bếp Sớm để được hỗ trợ.</p>
            </div>
        </div>

        {{-- Active QR Payment Area --}}
        <div class="payment-qr-grid" data-state-pending @if($isPaid || $isCancelled) hidden @endif>
            <div class="payment-qr-box">
                <div class="payment-qr-frame">
                    <img src="{{ asset($paymentQr['image']) }}?v={{ filemtime(public_path($paymentQr['image'])) }}" alt="Mã QR thanh toán {{ $paymentQr['account_number'] }} - {{ $paymentQr['account_name'] }}" width="220" height="220">
                </div>
                <span class="payment-qr-caption">Dùng ứng dụng ngân hàng / MoMo để quét mã</span>
            </div>

            <div class="payment-details-box">
                <dl class="payment-dl">
                    <div>
                        <dt>Phương thức</dt>
                        <dd><strong>{{ $method['title'] }}</strong></dd>
                    </div>
                    <div>
                        <dt>Số tài khoản / Ví</dt>
                        <dd>
                            <strong class="payment-mono">{{ $paymentQr['account_number'] }}</strong>
                            <button type="button" class="payment-copy-btn" data-copy="{{ $paymentQr['account_number'] }}">Sao chép</button>
                        </dd>
                    </div>
                    <div>
                        <dt>Chủ tài khoản</dt>
                        <dd><strong>{{ $paymentQr['account_name'] }}</strong></dd>
                    </div>
                    <div>
                        <dt>Số tiền cần chuyển</dt>
                        <dd>
                            <strong class="payment-amount">{{ number_format($amountDue, 0, ',', '.') }}đ</strong>
                            <button type="button" class="payment-copy-btn" data-copy="{{ $amountDue }}">Sao chép</button>
                        </dd>
                    </div>
                    <div>
                        <dt>Nội dung chuyển khoản</dt>
                        <dd>
                            <strong class="payment-mono">{{ $transferContent }}</strong>
                            <button type="button" class="payment-copy-btn" data-copy="{{ $transferContent }}">Sao chép</button>
                        </dd>
                    </div>
                </dl>

                <div class="payment-waiting" data-payment-waiting>
                    <span class="payment-pulse" aria-hidden="true"></span>
                    <span>Đang tự động kiểm tra trạng thái thanh toán…</span>
                </div>
                <p class="payment-hint">Khi thanh toán được xác nhận tự động hoặc bởi quản trị viên, màn hình này sẽ tự cập nhật ngay.</p>
            </div>
        </div>

        <footer class="payment-card-foot">
            <div class="payment-items-summary">
                <strong>{{ $items->sum('soluong') }} phần</strong> ·
                <span>{{ $items->pluck('tensp')->take(2)->implode(', ') }}@if($items->count() > 2) và {{ $items->count() - 2 }} món khác @endif</span>
            </div>
            <div class="payment-actions">
                <a class="button button-outline" href="{{ route('orders') }}">Xem đơn hàng</a>
                @if($order->status === 'pending' && !$isPaid)
                    <form method="post" action="{{ route('orders.cancel', $order->id) }}" data-confirm="Hủy đơn hàng #{{ $order->id }}?">
                        @csrf
                        <button type="submit" class="button button-outline danger">Hủy đơn</button>
                    </form>
                @endif
            </div>
        </footer>
    </section>
</div>
@endsection
