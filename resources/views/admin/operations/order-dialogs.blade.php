{{-- Modal: Hủy / Từ chối --}}
@if($cancelStates)
<dialog class="ops-od-dialog" id="od-cancel-dialog" aria-labelledby="od-cancel-title" @if($hasCancelError && old('status')!=='delivery_failed') data-od-autoopen @endif>
    <form class="ops-form" @if($inPanel) data-desk-form @endif method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
        @csrf
        <input type="hidden" name="action" value="transition">
        <input type="hidden" name="version" value="{{ $order->version }}">
        <div class="ops-od-dialog-head">
            <h2 id="od-cancel-title">{{ count($cancelStates) > 1 ? 'Hủy hoặc từ chối đơn #'.$order->id : 'Hủy đơn #'.$order->id }}</h2>
            <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
        </div>
        @if(count($cancelStates) > 1)
            <div class="ops-od-radio-row" role="radiogroup" aria-label="Chọn hành động">
                @foreach($cancelStates as $idx => $cs)
                    <label class="ops-od-radio-pill">
                        <input type="radio" name="status" value="{{ $cs }}" @checked(old('status', $cancelStates[0]) === $cs)>
                        <span>{{ \App\Support\OrderOperations::STATUSES[$cs] }}</span>
                    </label>
                @endforeach
            </div>
        @else
            <input type="hidden" name="status" value="{{ $cancelStates[0] }}">
        @endif
        <label>Lý do<textarea name="reason" rows="3" required maxlength="2000" placeholder="Nhập lý do hủy hoặc từ chối đơn…">{{ old('reason') }}</textarea>@error('reason')<span class="field-error">{{ $message }}</span>@enderror</label>
        <p class="ops-od-muted">{{ in_array($order->status,['pending','confirmed'],true)?'Hoàn số lượng món đã giữ.':'Không tự hoàn món đã chuẩn bị.' }} @if($paidSum>0)Sau khi dừng đơn, đối chiếu hoàn {{ $money($paidSum) }} riêng.@endif Lịch sử vẫn được giữ.</p>
        <div class="ops-od-form-actions">
            <button class="button button-outline danger" type="submit">Xác nhận</button>
            <button class="button button-outline" type="button" data-od-close>Đóng</button>
        </div>
    </form>
</dialog>
@endif


@if($canFail)
    <dialog class="ops-od-dialog" id="od-failed-dialog" aria-labelledby="od-failed-title" @if($hasCancelError && old('status')==='delivery_failed') data-od-autoopen @endif>
        <form class="ops-form" method="post" action="{{ route('ops.action',['orders',$order->id]) }}" @if($inPanel) data-desk-form @endif>
            @csrf
            <input type="hidden" name="action" value="transition">
            <input type="hidden" name="version" value="{{ $order->version }}">
            <input type="hidden" name="status" value="delivery_failed">
            <div class="ops-od-dialog-head">
                <h2 id="od-failed-title">Giao thất bại · {{ $orderCode }}</h2>
                <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
            </div>
            <label>Lý do giao thất bại<textarea name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea></label>
            <p class="ops-od-muted">Đơn chờ quyết định giao lại hoặc hủy. Không tự hoàn món hoặc tiền.</p>
            <div class="ops-od-form-actions">
                <button type="submit" class="button button-dark">Xác nhận giao thất bại</button>
                <button type="button" class="button button-outline" data-od-close>Đóng</button>
            </div>
        </form>
    </dialog>
@endif

@foreach(['collect'=>$canCredit,'refund'=>$canRefund] as $direction=>$enabled)
    @continue(!$enabled)
    @php
        $refund = $direction === 'refund';
        $dialog = $refund ? 'od-refund' : 'od-payment';
        $limit = $refund ? $paidSum : $remainingDue;
        $needsProof = $prepaid && !$refund;
        $restore = $hasPaymentError && old('direction','collect') === $direction;
    @endphp
    <dialog class="ops-od-dialog desk-receipt-dialog" id="{{ $dialog }}-dialog" aria-labelledby="{{ $dialog }}-title" @if($restore) data-od-autoopen @endif>
        <form class="ops-form" method="post" action="{{ route('ops.action',['orders',$order->id]) }}" data-desk-form data-receipt="{{ $direction }}" data-code="{{ $orderCode }}" autocomplete="off">
            @csrf
            <input type="hidden" name="action" value="payment">
            <input type="hidden" name="direction" value="{{ $direction }}">
            <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
            <input type="hidden" name="version" value="{{ $order->version }}">
            <div class="ops-od-dialog-head">
                <h2 id="{{ $dialog }}-title">{{ $refund?'Hoàn tiền':'Ghi nhận thu' }} · {{ $orderCode }}</h2>
                <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
            </div>
            <div class="desk-line">
                <span>{{ $refund?'Có thể hoàn tối đa':$orderMethod['title'] }}</span>
                <strong>{{ $money($limit) }}</strong>
            </div>
            @if($needsProof)
                <p class="desk-note">Đối chiếu ngày, số tiền và mã giao dịch do ngân hàng cấp. Không dùng nội dung chuyển tiền BS{{ $order->id }} làm mã.</p>
            @endif
            <label>{{ $refund?'Số tiền hoàn':'Số tiền nhận' }} (đồng)
                <input type="number" min="1" step="1" max="{{ $limit }}" inputmode="numeric" required name="amount" value="{{ $restore?old('amount'):$limit }}">
            </label>
            <label>{{ $needsProof?'Mã tham chiếu giao dịch':'Mã tham chiếu (nếu có)' }}
                <input name="reference" maxlength="100" value="{{ $restore?old('reference'):'' }}" @required($needsProof)>
            </label>
            <label>{{ $refund?'Lý do hoàn tiền':'Ghi chú (nếu có)' }}
                <textarea name="note" rows="2" maxlength="2000" @required($refund)>{{ $restore?old('note'):'' }}</textarea>
            </label>
            @if($needsProof)
                <label class="desk-verified"><input type="checkbox" name="verified" value="1" required>Tôi đã kiểm tra báo có và đối chiếu đúng mã, số tiền, đơn hàng.</label>
            @endif
            @if($restore)<p class="desk-stop">{{ $errors->first() }}</p>@endif
            <div class="ops-od-form-actions">
                <button class="button {{ $refund?'button-outline danger':'button-dark' }}" type="submit">{{ $refund?'Xác nhận hoàn tiền':'Ghi nhận thu' }}</button>
                <button class="button button-outline" type="button" data-od-close>Đóng</button>
            </div>
        </form>
    </dialog>
@endforeach
