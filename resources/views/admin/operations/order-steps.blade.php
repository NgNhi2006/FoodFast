<section class="ops-panel desk-steps">
    <div class="ops-panel-heading">
        <h2>{{ $forwardStates ? 'Bước tiếp theo' : 'Trạng thái đơn' }}</h2>
        <strong class="desk-sticky-id">{{ $orderCode }}</strong>
    </div>
    <div class="ops-panel-copy ops-od-actions-body">
        @if($blocked)
            <p class="desk-stop">Chuyển khoản còn thiếu {{ $money($remainingDue) }}. Đối chiếu tiền về trước khi xử lý.</p>
        @endif
        @if($order->status === 'delivery_failed')
            <p class="desk-stop">Giao thất bại. {{ $order->cancel_reason ?: 'Xem lý do trong lịch sử xử lý.' }}</p>
        @endif
        @if($blocked && $canCredit)
            <button type="button" class="button button-dark" data-od-open="od-payment-dialog">Đối chiếu chuyển khoản</button>
        @endif
        @if(!$forwardStates && !$cancelStates)
            <p class="ops-od-muted">{{ $isTerminal?'Đơn đã kết thúc. Lịch sử và chứng từ được giữ để đối soát.':'Bạn có quyền xem đơn, chưa được cấp quyền đổi trạng thái.' }}</p>
        @endif
        @if($inPanel && in_array($order->status,['confirmed','preparing'],true) && !$blocked)
            <strong>{{ $order->status==='confirmed'?'Đã chuyển sang bếp · Chờ chuẩn bị':'Bếp đang chuẩn bị món' }}</strong>
        @endif
        @foreach($forwardStates as $next)
            @php
                $label = match($next) {
                    'confirmed' => 'Xác nhận đơn',
                    'preparing' => 'Bắt đầu chuẩn bị',
                    'ready' => 'Báo sẵn sàng giao',
                    'delivering' => $order->status==='delivery_failed'?'Giao lại':'Bắt đầu giao',
                    'completed' => 'Hoàn thành đơn',
                    default => \App\Support\OrderOperations::STATUSES[$next],
                };
                $secondary = !$loop->first || ($inPanel && in_array($next,['ready','preparing'],true));
            @endphp
            <form class="ops-transition" method="post" action="{{ route('ops.action',['orders',$order->id]) }}" @if($inPanel) data-desk-form @endif>
                @csrf
                <input type="hidden" name="action" value="transition">
                <input type="hidden" name="status" value="{{ $next }}">
                <input type="hidden" name="version" value="{{ $order->version }}">
                <button class="button {{ $secondary?'button-outline':'button-dark' }} ops-od-primary-btn" type="submit" @disabled($blocked) aria-label="{{ $label }} {{ $orderCode }}">
                    {{ $label }}<span class="desk-button-code"> #{{ $order->id }}</span>
                </button>
            </form>
        @endforeach
        @if($canFail || $cancelStates)
            <div class="desk-exceptions">
                @if($canFail)
                    <button type="button" class="button button-outline" data-od-open="od-failed-dialog">Báo giao thất bại</button>
                @endif
                @if($cancelStates)
                    <button type="button" class="button button-outline danger ops-od-cancel-trigger" data-od-open="od-cancel-dialog">{{ count($cancelStates)>1?'Hủy / Từ chối':'Hủy đơn' }}</button>
                @endif
            </div>
        @endif
    </div>
</section>
