<div class="ops-print">
    <h1>Bếp Sớm · {{ $print==='kitchen'?'Phiếu bếp':'Phiếu giao' }} #{{ $order->id }}</h1>
    <p>{{ $orderCode }} · Đặt lúc {{ \App\Support\ShopSettings::time($order->created_at) }}</p>
    @foreach($items as $i)<p><strong>{{ $i->soluong }} × {{ $i->tensp }}</strong></p>@endforeach
    <p>Ghi chú · {{ $order->customer_note ?: 'Không có' }}</p>
    @if($print!=='kitchen')
        <p>{{ $order->name }} · {{ $order->tel }}</p><p>{{ $order->address }}</p>
        <p>{{ $orderMethod['title'] }} · {{ \App\Support\OrderOperations::PAYMENTS[$order->payment_status] }}</p>
        <dl class="ops-od-pay-dl desk-slip">
            <div><dt>Tổng đơn</dt><dd>{{ $money($order->total*1000) }}</dd></div>
            <div><dt>Đã thu ròng</dt><dd>{{ $money($paidSum) }}</dd></div>
            @if($closed)
                <div><dt>Cần hoàn</dt><dd>{{ $money(max(0,$paidSum)) }}</dd></div>
            @else
                <div><dt>{{ $blocked?'Còn thiếu':'Còn phải thu' }}</dt><dd>{{ $money($remainingDue) }}</dd></div>
            @endif
        </dl>
        @if($closed || $order->status==='delivery_failed')
            <p class="desk-stop">Dừng bàn giao · {{ \App\Support\OrderOperations::STATUSES[$order->status] }}. Không thu tiền.</p>
        @elseif($blocked)
            <p class="desk-stop">Dừng bàn giao · Đối chiếu chuyển khoản với quầy. Không thu COD thay cho khoản thiếu.</p>
        @elseif($order->status==='completed')
            <p>Đơn đã hoàn thành. Kiểm tra tại quầy, không giao lại.</p>
        @elseif($order->payment_status==='unknown')
            <p class="desk-stop">Chưa đối soát. Kiểm tra tại quầy trước khi giao hoặc thu.</p>
        @else
            <p><strong>{{ $remainingDue ? 'Thu khi giao · '.$money($remainingDue) : 'Không thu thêm khi giao' }}</strong></p>
        @endif
        <p>Đối soát trên phiếu lúc {{ now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }} · Giờ Việt Nam</p>
        <p>Giờ in <time data-print-time>{{ now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}</time></p>
    @endif
    <button type="button" class="button button-dark" data-print>In phiếu</button>
    <a href="{{ route('ops.order',$order->id) }}">Trở lại đơn</a>
</div>
