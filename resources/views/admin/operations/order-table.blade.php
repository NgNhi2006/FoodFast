@if($rows->isEmpty())@include('admin.operations.empty',['emptyTitle'=>'Chưa có đơn phù hợp','emptyText'=>'Đơn khách gửi hoặc đơn tạo thủ công sẽ xuất hiện tại đây. Kiểm tra bộ lọc nếu bạn đang tìm đơn cũ.'])@else<div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn"><table class="data-table ops-order-table"><thead><tr><th>Đơn / Thời gian</th><th>Khách / Phụ trách</th><th>Xử lý</th><th>Thanh toán</th><th class="numeric">Giá trị đơn</th><th>Thao tác</th></tr></thead><tbody>@foreach($rows as $o)@php($orderCode=\App\Support\OrderOperations::orderCode($o))<tr><td data-label="Đơn"><a class="ops-order-id" href="{{ route('ops.order',$o->id) }}">{{ $orderCode }}</a><small>{{ $o->created_at ? \App\Support\ShopSettings::time($o->created_at) : 'Đơn nhập cũ · chưa có ngày' }}</small>
@if($section==='orders')
    <details class="desk-items">
        <summary>{{ $orderLines->get($o->id,collect())->sum('soluong') }} phần · Xem món</summary>
        @foreach($orderLines->get($o->id,collect()) as $line)
            <div>{{ $line->soluong }} × {{ $line->tensp }}</div>
        @endforeach
        @if($o->customer_note)<small>Ghi chú · {{ $o->customer_note }}</small>@endif
        <small>{{ $o->address }}</small>
    </details>
@endif
</td><td data-label="Khách"><strong>{{ $o->name }}</strong><small>{{ $o->tel }} · {{ $o->assigned_to ?? 'Chưa phân công' }}</small></td><td data-label="Xử lý">@include('admin.operations.status',['status'=>$o->status])</td><td data-label="Thanh toán">@include('admin.operations.status',['status'=>$o->payment_status])
<small>{{ match((int)$o->pttt){0=>'COD', \App\Support\OrderOperations::PREPAY=>'Chuyển khoản trước', default=>\App\Support\OrderOperations::paymentMethodByCode((int)$o->pttt)['title']} }}</small></td><td data-label="Giá trị đơn" class="numeric"><strong>{{ number_format($o->total*1000,0,',','.') }}đ</strong></td><td>
@if($section==='orders' && $o->status==='pending' && \App\Support\OperationsAccess::allows($currentAccount,'orders','write'))
    @if((int)$o->pttt === \App\Support\OrderOperations::PREPAY && $o->payment_status!=='paid' && $o->total>0)
        <small>Kiểm tra tiền trước</small>
    @else
        <form method="post" action="{{ route('ops.action',['orders',$o->id]) }}" class="desk-confirm">
            @csrf
            <input type="hidden" name="action" value="transition">
            <input type="hidden" name="version" value="{{ $o->version }}">
            <input type="hidden" name="status" value="confirmed">
            <button type="submit" class="button button-dark" aria-label="Xác nhận đơn {{ $orderCode }}">Xác nhận đơn</button>
        </form>
    @endif
@endif
<a class="table-action" href="{{ route('ops.order',$o->id) }}">Mở đơn <span class="sr-only">{{ $orderCode }}</span></a></td></tr>@endforeach</tbody></table></div>@include('admin.operations.scroll-hint')@endif @include('admin.operations.pagination')
