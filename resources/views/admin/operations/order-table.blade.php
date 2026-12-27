@php
    $isOrders = $section === 'orders';
    $canViewOrder = \App\Support\OperationsAccess::allows($currentAccount,'orders');
    $canProgress = $isOrders && \App\Support\OperationsAccess::allows($currentAccount,'orders','write');
    $pendingGroup = request('status') === 'pending' && request('sort') !== 'newest';
    $lastGroup = null;
@endphp
@if($rows->isEmpty())
    @include('admin.operations.empty',['emptyTitle'=>'Chưa có đơn phù hợp','emptyText'=>'Đơn khách gửi hoặc đơn tạo thủ công sẽ xuất hiện tại đây. Kiểm tra bộ lọc nếu bạn đang tìm đơn cũ.'])
@else
    @if($isOrders)
        <div class="desk-rows">
    @else
        <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn">
        <table class="data-table ops-order-table"><thead><tr><th>Đơn / Thời gian</th><th>Khách / Phụ trách</th><th>Xử lý</th><th>Thanh toán</th><th class="numeric">Giá trị đơn</th><th>Thao tác</th></tr></thead><tbody>
    @endif
    @foreach($rows as $o)
        @php
            $orderCode = \App\Support\OrderOperations::orderCode($o);
            $orderUrl = route('ops.order',$o->id);
            $placedAt = $o->created_at ? \App\Support\ShopSettings::time($o->created_at) : 'Đơn nhập cũ · chưa có ngày';
            $net = (int) $o->net_paid;
            $closed = in_array($o->status, ['cancelled','rejected'],true);
            $due = $closed ? max(0,$net) : max(0,$o->total*1000 - $net);
            $prepaid = (int) $o->pttt === \App\Support\OrderOperations::PREPAY;
            $blocked = !$closed && $prepaid && $due > 0;
            $method = match((int)$o->pttt){
                0 => 'COD',
                \App\Support\OrderOperations::PREPAY => 'Chuyển khoản trước',
                default => \App\Support\OrderOperations::paymentMethodByCode((int)$o->pttt)['title'],
            };
            $balance = ($closed ? 'Cần hoàn ' : 'Còn thu ').number_format($due,0,',','.').'đ';
        @endphp
        @if(!$isOrders)
            <tr data-order-id="{{ $o->id }}">
                <td data-label="Đơn">
                    @if($canViewOrder)<a class="ops-order-id" href="{{ $orderUrl }}">{{ $orderCode }}</a>
                    @else<strong>{{ $orderCode }}</strong>@endif
                    <small>{{ $placedAt }}</small>
                </td>
                <td data-label="Khách"><strong>{{ $o->name }}</strong><small>{{ $o->tel }} · {{ $o->assigned_to ?? 'Chưa phân công' }}</small></td>
                <td data-label="Xử lý">@include('admin.operations.status',['status'=>$o->status])</td>
                <td data-label="Thanh toán">@include('admin.operations.status',['status'=>$o->payment_status])<small>{{ $method }}</small></td>
                <td data-label="Giá trị đơn" class="numeric"><strong>{{ number_format($o->total*1000,0,',','.') }}đ</strong>
                    @if($due)<small class="desk-balance">{{ $balance }}</small>@endif
                </td>
                <td>@if($canViewOrder)<a class="table-action" href="{{ $orderUrl }}">Mở đơn <span class="sr-only">{{ $orderCode }}</span></a>@else Chỉ xem @endif</td>
            </tr>
        @else
            @if($pendingGroup && $blocked !== $lastGroup)
                <h2 class="desk-group">{{ $blocked ? 'Chờ đối chiếu tiền' : 'Có thể tiếp nhận' }}</h2>
                @php($lastGroup = $blocked)
            @endif
            <article class="desk-row" data-order-id="{{ $o->id }}" data-version="{{ $o->version }}" data-state="{{ $o->status }}" aria-label="{{ $orderCode }}">
                <div class="desk-meta">
                    <a class="ops-order-id" href="{{ $orderUrl }}" data-open-order>{{ $orderCode }}</a>
                    @include('admin.operations.status',['status'=>$o->status])
                    <small>{{ $placedAt }}</small>
                    @if($o->status==='pending' && $o->created_at)
                        @php($placed = \Carbon\Carbon::parse($o->created_at,'UTC'))
                        <strong class="desk-age" data-wait="{{ $placed->timestamp }}">Đã chờ {{ max(0,(int) $placed->diffInMinutes(now('UTC'),false)) }} phút</strong>
                    @endif
                </div>
                <div class="desk-dishes">
                    @forelse($orderLines->get($o->id,collect()) as $line)
                        <strong>{{ $line->soluong }} × {{ $line->tensp }}</strong>
                    @empty <span>Chưa có dòng món</span> @endforelse
                    @if(filled($o->customer_note))<div class="desk-note"><b>Ghi chú</b> · {{ $o->customer_note }}</div>@endif
                </div>
                <div class="desk-recipient">
                    <strong>{{ $o->name }}</strong>
                    <span>{{ $o->tel }} · {{ $o->address }}</span>
                    <small>{{ $o->assigned_to ?? 'Chưa phân công' }}</small>
                </div>
                <div class="desk-sum">
                    <strong>{{ number_format($o->total*1000,0,',','.') }}đ</strong>
                    <span>{{ $method }}</span>
                    @include('admin.operations.status',['status'=>$o->payment_status])
                    @if($due)<b class="desk-balance">{{ $balance }}</b>@endif
                </div>
                <div class="desk-actions">
                    @if($canProgress && $o->status==='pending' && !$blocked)
                        <form method="post" action="{{ route('ops.action',['orders',$o->id]) }}" class="desk-confirm" data-desk-form>
                            @csrf
                            <input type="hidden" name="action" value="transition">
                            <input type="hidden" name="version" value="{{ $o->version }}">
                            <input type="hidden" name="status" value="confirmed">
                            <button type="submit" class="button button-dark" aria-label="Xác nhận đơn {{ $orderCode }}">Xác nhận #{{ $o->id }}</button>
                        </form>
                    @endif
                    <a class="button button-outline" data-open-order href="{{ $orderUrl }}">{{ $blocked?'Đối chiếu':'Mở đơn' }} <span class="sr-only">{{ $orderCode }}</span></a>
                </div>
            </article>
        @endif
    @endforeach
    @if($isOrders)
        </div>
    @else
        </tbody></table></div>
        @include('admin.operations.scroll-hint')
    @endif
@endif
@include('admin.operations.pagination')
