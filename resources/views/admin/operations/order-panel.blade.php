<div class="desk-sheet" data-sheet="{{ $order->id }}" data-state="{{ $order->status }}" data-version="{{ $order->version }}">
    <header class="desk-sheet-head">
        <div>
            <h2>{{ $orderCode }}</h2>
            @include('admin.operations.status',['status'=>$order->status])
            @include('admin.operations.status',['status'=>$order->payment_status])
        </div>
        <button class="icon-button" type="button" aria-label="Đóng chi tiết, trở về danh sách" data-panel-close><x-icon name="close"/></button>
    </header>
    <div data-pin class="desk-pin" hidden>Đơn đang mở đã ra khỏi trang lọc. Bạn vẫn có thể theo dõi tại đây.</div>
    <div class="desk-sheet-content">
        <div class="desk-summary">
            <div class="desk-caption">
                <small>{{ \App\Support\ShopSettings::time($order->created_at) }}</small>
                <a href="{{ route('ops.order',$order->id) }}" data-open-full>Mở trang đầy đủ</a>
            </div>
            @if(filled($order->customer_note))<div class="desk-note"><b>Ghi chú</b> · {{ $order->customer_note }}</div>@endif
            @foreach($items as $i)
                <div class="desk-line"><strong>{{ $i->soluong }} × {{ $i->tensp }}</strong><span>{{ $money($i->thanhtien) }}</span></div>
            @endforeach
            <div class="desk-address">
                <strong>{{ $order->name }}</strong> · {{ $order->tel }}<br>{{ $order->address }} @include('partials.order-pin')
                @if($assignedStaff)<br>Phụ trách · {{ $assignedStaff->hoten ?: $assignedStaff->tendangnhap }}@endif
                @if($order->internal_note)<br>Nội bộ · {{ $order->internal_note }}@endif
            </div>
            @if($order->discount || $order->promotion_code)
                <div class="desk-line"><span>Giảm giá {{ $order->promotion_code }}</span><span>−{{ $money($order->discount*1000) }}</span></div>
            @endif
            <div class="desk-line"><span>Phí giao</span><span>{{ $money($order->delivery_fee*1000) }}</span></div>
            <div class="desk-line desk-total"><strong>Tổng đơn</strong><strong>{{ $money($order->total*1000) }}</strong></div>
        </div>
        @include('admin.operations.order-ledger')
        <details class="ops-disclosure ops-od-history">
            <summary>Lịch sử xử lý · {{ $events->count() }}</summary>
            <ol class="ops-history">
                @foreach($events as $e)
                    <li><strong>{{ $e->detail ?: $e->action }}</strong><small>{{ \App\Support\ShopSettings::time($e->created_at) }} · {{ $e->actor ?? 'Hệ thống' }}</small></li>
                @endforeach
            </ol>
        </details>
    </div>
    @unless($isTerminal)
        @include('admin.operations.order-steps')
    @endunless
    @include('admin.operations.order-dialogs')
</div>
