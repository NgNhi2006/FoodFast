<section class="ops-panel desk-ledger">
    <div class="ops-panel-heading">
        <h2>Đối soát tiền</h2>
        @if($order->total==0)<strong>Không cần thu</strong>@endif
    </div>
    <div class="ops-panel-copy ops-od-pay-summary">
        <dl class="ops-od-pay-dl">
            <div><dt>Phương thức</dt><dd><strong>{{ $orderMethod['title'] }}</strong></dd></div>
            <div><dt>Đã thu ròng</dt><dd><strong class="ops-od-money">{{ $money($paidSum) }}</strong></dd></div>
            @if(!$closed)
                <div><dt>{{ $blocked?'Còn thiếu':($order->pttt==0 && !$isTerminal?'Cần thu khi giao':'Còn phải thu') }}</dt><dd><strong class="ops-od-due">{{ $money($remainingDue) }}</strong></dd></div>
            @elseif($paidSum>0)
                <div><dt>Cần hoàn</dt><dd><strong class="ops-od-due">{{ $money($paidSum) }}</strong></dd></div>
            @endif
        </dl>
        @if($quickCOD)
            <form class="ops-transition" method="post" action="{{ route('ops.action',['orders',$order->id]) }}" data-desk-form
                  data-cash-confirm="Đã nhận đủ {{ $money($remainingDue) }} tiền COD cho đơn {{ $orderCode }}? Chỉ xác nhận nếu đã nhận tiền thực tế.">
                @csrf
                <input type="hidden" name="action" value="payment">
                <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                <input type="hidden" name="version" value="{{ $order->version }}">
                <input type="hidden" name="direction" value="collect">
                <input type="hidden" name="amount" value="{{ $remainingDue }}">
                <input type="hidden" name="note" value="Xác nhận đã nhận đủ tiền COD thực tế">
                <button type="submit" class="button {{ $order->status==='completed'?'button-dark':'button-outline' }} ops-od-primary-btn">Ghi nhận đã thu đủ ({{ $money($remainingDue) }})</button>
            </form>
        @endif
        @if($canCredit && !$blocked)
            <button type="button" class="button button-outline ops-od-pay-trigger" data-od-open="od-payment-dialog">Ghi nhận thu {{ $quickCOD?'một phần':'' }}</button>
        @endif
        @if($canRefund)
            <button type="button" class="button button-outline ops-od-pay-trigger" data-od-open="od-refund-dialog">Hoàn tiền</button>
        @endif
        @if(!$canCollect && ($blocked || ($closed && $paidSum>0)))
            <p class="ops-od-muted">Nhờ người có quyền thu và hoàn tiền kiểm tra chứng từ.</p>
        @endif
    </div>
    @if($canCollect && $payments->isNotEmpty())
        <ol class="ops-history ops-od-tx-list">
            @foreach($payments as $p)
                <li id="phieu-{{ $p->id }}" tabindex="-1">
                    <div class="ops-od-tx-row">
                        <strong>{{ $p->amount<0?'Hoàn':'Thu' }} {{ $money(abs($p->amount)) }}</strong>
                        <small>{{ \App\Support\ShopSettings::time($p->created_at,'d/m H:i') }} · {{ $p->actor }}</small>
                    </div>
                    <span>Phiếu #{{ $p->id }}@if($p->reference) · {{ $p->reference }}@endif @if($p->note) · {{ $p->note }}@endif</span>
                </li>
            @endforeach
        </ol>
    @endif
</section>
