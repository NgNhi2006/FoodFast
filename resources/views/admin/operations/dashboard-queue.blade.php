@php
    $seeOrders = \App\Support\OperationsAccess::allows($currentAccount,'orders');
    $seeKitchen = \App\Support\OperationsAccess::allows($currentAccount,'kitchen');
    $states = ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận, chờ bếp','preparing'=>'Đang chuẩn bị','ready'=>'Sẵn sàng giao','delivering'=>'Đang giao','delivery_failed'=>'Giao thất bại'];
    if ($liveCounts['legacy'] ?? 0) $states['legacy'] = 'Chưa phân loại';
@endphp
<section class="shift-queue" data-shift aria-label="Công việc hiện tại">
    <div class="ops-panel shift-activity">
        <div class="shift-title">
            <h2>Đơn cần theo dõi · {{ $liveCounts->sum() }}</h2>
            @if($pendingTotal && $seeOrders)
                <a class="button button-dark" href="{{ route('admin.index',['orders','status'=>'pending']) }}">Xử lý ngay · {{ $pendingTotal }}</a>
            @elseif($seeOrders)
                <a class="dash-text-link" href="{{ route('admin.index','orders') }}">Tất cả đơn</a>
            @endif
        </div>
        @if($attention->isEmpty())
            <p class="shift-empty">Không có đơn đang xử lý.</p>
        @elseif($seeOrders)
            <div class="shift-stream" tabindex="0" aria-label="Tối đa 8 đơn cần theo dõi">
                @foreach($attention as $o)
                    @php($blocked = (int) $o->pttt === \App\Support\OrderOperations::PREPAY && $o->net_paid < $o->total * 1000)
                    <a class="shift-row" data-shift-order="{{ $o->id }}" href="{{ route('ops.order',$o->id) }}">
                        <div><strong>{{ \App\Support\OrderOperations::orderCode($o) }}</strong> <small>{{ $o->created_at ? \App\Support\ShopSettings::time($o->created_at,'d/m H:i') : '' }}</small>
                            <span class="ops-status state-{{ $o->status }}">{{ $states[$o->status] }}</span>
                        </div>
                        <div><span>{{ $o->lines->map(fn($i) => $i->soluong.' × '.$i->tensp)->join(', ') }}</span><b>{{ number_format($o->total*1000,0,',','.') }}đ</b></div>
                        @if($o->customer_note)<em>Ghi chú · {{ $o->customer_note }}</em>@endif
                        <small @class(['shift-blocked'=>$blocked])>{{ \App\Support\OrderOperations::paymentMethodByCode((int) $o->pttt)['title'] }} · {{ $blocked ? 'Thiếu tiền, dừng xử lý' : \App\Support\OrderOperations::PAYMENTS[$o->payment_status] }}</small>
                    </a>
                @endforeach
            </div>
        @else
            <p class="shift-empty">Tài khoản chỉ xem tổng số theo trạng thái.</p>
        @endif
        <div class="shift-footer">
            <small class="shift-fresh" data-fresh>Kiểm tra lúc {{ now('Asia/Ho_Chi_Minh')->format('H:i:s') }} · toàn cửa hàng</small>
            @if($seeKitchen)<a class="dash-text-link" href="{{ route('admin.index','kitchen') }}">Mở màn hình bếp</a>@endif
        </div>
    </div>
    <div class="ops-panel shift-counts">
        <div class="shift-title"><h2>Tiến độ hiện tại</h2></div>
        @foreach($states as $key=>$label)
            <a @if($seeOrders) href="{{ route('admin.index',['orders','status'=>$key]) }}" @endif
               @class(['shift-state','shift-urgent'=>($liveCounts[$key] ?? 0) && in_array($key,['pending','confirmed','delivery_failed'])])>
                {{ $label }} <strong data-pill="{{ $key }}">{{ $liveCounts[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>
</section>
