@extends('auth.account-layout')
@section('title','Đơn hàng của tôi · Bếp Sớm')
@section('account-content')
@php
    use App\Support\OrderOperations;
    $money = fn($v) => number_format($v * 1000, 0, ',', '.').'đ';
    $groups = ['all'=>'Tất cả','pending'=>'Chờ xác nhận','progress'=>'Đang xử lý','delivering'=>'Đang giao','completed'=>'Hoàn thành','closed'=>'Đã hủy / từ chối'];
@endphp
<div class="ac-panel">
    <header class="ac-heading">
        <div><h1>Đơn hàng của tôi</h1><p>Lịch sử đơn hàng và tình trạng giao món.</p></div>
        @if($orders->count())
            <label class="ac-field"><span class="sr-only">Tìm đơn hàng</span><input id="order-search" type="search" placeholder="Tìm mã đơn hoặc tên món"></label>
        @endif
    </header>
    @if($orders->count())
        <div class="ac-filters" aria-label="Lọc trạng thái">
            @foreach($groups as $value=>$label)
                <button type="button" data-filter="{{ $value }}" aria-pressed="{{ $loop->first?'true':'false' }}">{{ $label }}</button>
            @endforeach
        </div>
    @else
        <div class="ac-body"><p>Bạn chưa có đơn hàng nào.</p><a class="ac-primary" href="{{ route('catalog') }}">Khám phá thực đơn</a></div>
    @endif
</div>
@foreach($orders as $order)
    @php
        $method = OrderOperations::paymentMethodByCode((int) $order->pttt);
        $group = match($order->status) {
            'cancelled','rejected'=>'closed',
            'preparing','confirmed','ready','delivery_failed'=>'progress',
            default=>$order->status
        };
    @endphp
    <article class="ac-panel ac-order" id="don-{{ $order->id }}" data-group="{{ $group }}" tabindex="-1">
        <header class="ac-heading">
            <div><h2>Đơn hàng #{{ $order->id }}</h2><p>{{ OrderOperations::orderCode($order) }} @if($order->created_at) · {{ \App\Support\ShopSettings::time($order->created_at, 'd/m/Y H:i') }} @endif</p></div>
            <strong>{{ OrderOperations::STATUSES[$order->status] ?? 'Chưa phân loại' }}</strong>
        </header>
        @foreach($items->get($order->id,collect()) as $item)
            <div class="ac-food">
                @include('partials.food-picture',['filename'=>$item->img,'alt'=>$item->tensp])
                <div><h3>{{ $item->tensp }}</h3><span>{{ $money($item->dongia) }} × {{ $item->soluong }}</span></div>
                <strong>{{ $money($item->dongia*$item->soluong) }}</strong>
            </div>
        @endforeach
        <div class="ac-receipt">
            <div><strong>{{ $order->name }}</strong> · {{ $order->tel }}<br>{{ $order->address }} @include('partials.order-pin')<br>{{ $order->email }}
                @if($order->customer_note)<p>Ghi chú cho bếp · {{ $order->customer_note }}</p>@endif
                @if($order->status === 'delivery_failed')<p>Chưa giao được đơn. Bạn có thể liên hệ Bếp Sớm để hẹn giao lại.</p>@endif
                @if($group==='closed' && $order->cancel_reason)<p>Lý do · {{ $order->cancel_reason }}</p>@endif
            </div>
            <div>{{ $method['title'] }} · {{ OrderOperations::PAYMENTS[$order->payment_status] ?? 'Chưa đối soát' }}
                <br>Phí giao {{ $money($order->delivery_fee) }} @if($order->discount) · Giảm {{ $money($order->discount) }} @endif
                <p>Tổng đơn <strong>{{ $money($order->total) }}</strong></p>
            </div>
        </div>
        <footer>
            @if((int) $order->pttt === OrderOperations::PREPAY && $group !== 'closed' && $order->total > 0 && $order->payment_status !== 'paid')
                <a class="ac-primary" href="{{ route('orders.payment',$order->id) }}">Xem thanh toán</a>
            @endif
            <a class="ac-link" href="{{ route('contact',['topic'=>'don-hang','order_reference'=>(string)$order->id]) }}">Liên hệ người bán</a>
            @if($order->status==='pending')
                <form method="post" action="{{ route('orders.cancel',$order->id) }}" data-confirm="Hủy đơn hàng #{{ $order->id }}? Lịch sử đơn vẫn được giữ.">
                    @csrf<button class="ac-secondary" type="submit">Hủy đơn hàng</button>
                </form>
            @endif
        </footer>
    </article>
@endforeach
@if($orders->count())
    <p id="order-empty" class="ac-panel ac-body" role="status" hidden>Không có đơn phù hợp. Hãy đổi từ khóa hoặc trạng thái.</p>
    <script>
        const search = document.querySelector('#order-search');
        const filters = document.querySelectorAll('.ac-filters button');
        function filterOrders() {
            const group = document.querySelector('.ac-filters [aria-pressed=true]').dataset.filter;
            let matches = 0;
            document.querySelectorAll('.ac-order').forEach(row => {
                const text = [...row.querySelectorAll('header,h3')].map(el => el.textContent).join(' ').toLowerCase();
                row.hidden = (group !== 'all' && group !== row.dataset.group) || !text.includes(search.value.trim().toLowerCase());
                if (!row.hidden) matches++;
            });
            document.querySelector('#order-empty').hidden = matches > 0;
        }
        filters.forEach(button => button.onclick = () => {
            filters.forEach(item => item.setAttribute('aria-pressed', item === button));
            filterOrders();
        });
        search.oninput = filterOrders;
    </script>
@endif
@endsection
