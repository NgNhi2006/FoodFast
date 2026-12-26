@extends('auth.account-layout')
@section('title','Thanh toán trước · Bếp Sớm')
@section('account-content')
@php($code = \App\Support\OrderOperations::orderCode($order))
<section class="ac-panel">
    <header class="ac-heading">
        <div><h1>Thanh toán trước</h1><p>Đơn {{ $code }} · {{ \App\Support\OrderOperations::STATUSES[$order->status] }}</p></div>
        <a class="ac-link" href="{{ route('orders') }}#don-{{ $order->id }}">Xem đơn hàng</a>
    </header>
    <div class="ac-body ac-info">
        @if($isCancelled)
            <strong>Đơn đã dừng xử lý. Vui lòng không chuyển tiền.</strong>
        @elseif($isPaid || $amountDue === 0)
            <strong>{{ $amountDue === 0 && !$totalAmount ? 'Đơn không cần thanh toán.' : 'Cửa hàng đã ghi nhận đủ tiền.' }}</strong>
        @else
            <div><h2>Còn phải trả {{ number_format($amountDue,0,',','.') }}đ</h2>
                <p>Chờ cửa hàng xác nhận tiền về. Nếu đã chuyển, bạn không cần chuyển lại.</p></div>
            @if($transfer['bank'] && $transfer['number'] && $transfer['holder'])
                <div>Ngân hàng <strong>{{ $transfer['bank'] }}</strong></div>
                <div>Chủ tài khoản <strong>{{ $transfer['holder'] }}</strong></div>
                <div>Số tài khoản <strong>{{ $transfer['number'] }}</strong></div>
                <div>Nội dung chuyển khoản <strong>BS{{ $order->id }}</strong></div>
            @else
                <p>Cửa hàng chưa công bố tài khoản nhận tiền. Vui lòng liên hệ Bếp Sớm để nhận hướng dẫn chuyển khoản cho đơn {{ $code }}.</p>
            @endif
            <div class="ac-choice">
                <a class="ac-primary" href="{{ route('orders.payment',$order->id) }}">Kiểm tra thanh toán</a>
                <a class="ac-secondary" href="{{ route('contact',['topic'=>'don-hang','order_reference'=>(string)$order->id]) }}">Liên hệ cửa hàng</a>
            </div>
        @endif
    </div>
</section>
@endsection
