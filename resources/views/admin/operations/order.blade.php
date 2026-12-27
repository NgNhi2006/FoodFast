@extends('layouts.admin')
@section('title',$title)
@section('content')
@include('admin.operations.order-assets')
@php
    $money = fn ($value) => number_format($value,0,',','.').'đ';
    $orderCode = \App\Support\OrderOperations::orderCode($order);
    $paidSum = (int) $payments->sum('amount');
    $remainingDue = max(0,(int) $order->total * 1000 - $paidSum);
    $orderMethod = \App\Support\OrderOperations::paymentMethodByCode((int) $order->pttt);
    $prepaid = (int) $order->pttt === \App\Support\OrderOperations::PREPAY;
    $closed = in_array($order->status,['cancelled','rejected'],true);
    $isTerminal = $closed || $order->status === 'completed';
    $canWrite = \App\Support\OperationsAccess::allows($currentAccount,'orders','write');
    $canCollect = \App\Support\OperationsAccess::allows($currentAccount,'payments','collect');
    $canCredit = $canCollect && !$closed && $remainingDue > 0;
    $canRefund = $canCollect && $paidSum > 0;
    $blocked = $prepaid && !$closed && $remainingDue > 0;
    $quickCOD = $canCredit && (int)$order->pttt === 0;
    $nextStates = $canWrite ? (\App\Support\OrderOperations::NEXT[$order->status] ?? []) : [];
    $forwardStates = array_values(array_diff($nextStates,['cancelled','rejected','delivery_failed']));
    $cancelStates = array_values(array_intersect($nextStates,['cancelled','rejected']));
    $canFail = in_array('delivery_failed',$nextStates,true);
    $assignedStaff = $order->assigned_to ? $staff->firstWhere('tendangnhap', $order->assigned_to) : null;
    $hasDetailsError = $errors->hasAny(['name','tel','email','address','assigned_to','internal_note']);
    $hasPaymentError = old('action') === 'payment' && $errors->any();
    $hasCancelError = $errors->has('reason');
    $inPanel = request()->header('X-Order-Panel') === '1';
@endphp

@if($print)
    @include('admin.operations.order-print')
@elseif($inPanel)
    @include('admin.operations.order-panel')
@else
{{-- 1. Compact Header (1-2 lines) --}}
<header class="ops-od-header">
    <div class="ops-od-header-main">
        <a data-reports-list="{{ \App\Support\OperationsAccess::allows($currentAccount,'reports')?route('admin.index','reports'):'' }}" data-payments-list="{{ \App\Support\OperationsAccess::allows($currentAccount,'payments')?route('admin.index','payments'):'' }}" class="ops-od-back" href="{{ route('admin.index','orders') }}" data-list-back aria-label="Trở về danh sách đơn">← Danh sách đơn</a>
        <div class="ops-od-title-row">
            <h1>{{ \App\Support\OrderOperations::orderCode($order) }}</h1>
            @include('admin.operations.status',['status'=>$order->status])
            @include('admin.operations.status',['status'=>$order->payment_status])
            <span class="ops-od-time">{{ \App\Support\ShopSettings::time($order->created_at) }}</span>
        </div>
    </div>
    <div class="ops-od-header-side">
        <strong class="ops-od-total">{{ number_format($order->total*1000,0,',','.') }}đ</strong>
        <details class="ops-od-menu" data-od-dropdown>
            <summary class="button button-outline ops-od-btn-sm">In phiếu <x-icon name="chevron-down"/></summary>
            <div class="ops-od-dropdown">
                <a href="{{ route('ops.order',[$order->id,'print'=>'kitchen']) }}">In phiếu bếp</a>
                <a href="{{ route('ops.order',[$order->id,'print'=>'delivery']) }}">In phiếu giao</a>
            </div>
        </details>
        @if(\App\Support\OperationsAccess::allows($currentAccount,'orders','create'))
        <details class="ops-od-menu" data-od-dropdown>
            <summary class="button button-outline ops-od-btn-icon" aria-label="Thao tác khác">⋯</summary>
            <div class="ops-od-dropdown">
                <a href="{{ route('ops.create',['from'=>$order->id]) }}">Tạo lại đơn</a>
            </div>
        </details>
        @endif
    </div>
</header>

@if($order->status==='legacy')<p class="ops-note">Đơn nhập cũ không có lịch sử xử lý và chứng từ thu tiền. Đối chiếu thực tế trước khi phân loại; website giữ nguyên giá trị và món cũ.</p>@endif

<div class="ops-columns ops-order-columns ops-od-grid">
    {{-- 2. Left Column --}}
    <div class="ops-od-col">
        {{-- Card: Món trong đơn --}}
        <section class="ops-panel">
            <div class="ops-panel-heading">
                <h2>Món trong đơn</h2>
                @if($order->status==='pending' && $canWrite)
                    <button type="button" class="button button-outline ops-od-btn-sm" data-od-open="od-items-dialog">Sửa món</button>
                @endif
            </div>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Món trong đơn">
                <table class="data-table ops-order-table ops-line-items">
                    <thead><tr><th>Món</th><th class="numeric">SL</th><th class="numeric">Đơn giá đã chốt</th><th class="numeric">Thành tiền</th></tr></thead>
                    <tbody>
                        @foreach($items as $i)
                        <tr>
                            <td data-label="Món"><div class="table-product">@include('partials.food-picture',['filename'=>$i->img,'alt'=>''])<strong>{{ $i->tensp }}</strong></div></td>
                            <td data-label="Số lượng" class="numeric">{{ $i->soluong }}</td>
                            <td data-label="Đơn giá đã chốt" class="numeric">{{ number_format($i->dongia*1000,0,',','.') }}đ</td>
                            <td data-label="Thành tiền" class="numeric">{{ number_format($i->thanhtien,0,',','.') }}đ</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.operations.scroll-hint')
            <dl class="ops-totals">
                <div><dt>Tiền món</dt><dd>{{ number_format($items->sum('thanhtien'),0,',','.') }}đ</dd></div>
                @if($order->discount > 0 || $order->promotion_code)
                <div><dt>Giảm giá {{ $order->promotion_code }}</dt><dd>−{{ number_format($order->discount*1000,0,',','.') }}đ</dd></div>
                @endif
                <div><dt>Phí giao</dt><dd>{{ number_format($order->delivery_fee*1000,0,',','.') }}đ</dd></div>
                <div class="ops-od-totals-grand"><dt>Tổng đơn đã chốt</dt><dd><strong>{{ number_format($order->total*1000,0,',','.') }}đ</strong></dd></div>
            </dl>
            <div class="ops-od-note-row{{ filled($order->customer_note)?' desk-note':'' }}">
                <strong>Khách ghi chú:</strong>
                <span>{{ $order->customer_note ?: 'Không có' }}</span>
                @if($order->cancel_reason)
                    <span class="ops-od-cancel-reason"><strong>{{ $order->status==='delivery_failed'?'Lý do giao thất bại':'Lý do kết thúc' }}</strong> {{ $order->cancel_reason }}</span>
                @endif
            </div>
        </section>

        {{-- Card: Người nhận & phân công (read-only default) --}}
        <section class="ops-panel" data-od-recipient>
            <div class="ops-panel-heading">
                <h2>Người nhận &amp; phân công</h2>
                @if(!$isTerminal && $canWrite)
                    <button type="button" class="button button-outline ops-od-btn-sm" data-od-edit-toggle @if($hasDetailsError) hidden @endif>Chỉnh sửa</button>
                @endif
            </div>
            <dl class="ops-od-readonly" data-od-view @if($hasDetailsError) hidden @endif>
                <div><dt>Họ tên</dt><dd>{{ $order->name }}</dd></div>
                <div><dt>Số điện thoại</dt><dd>{{ $order->tel }}</dd></div>
                <div class="ops-od-wide"><dt>Địa chỉ</dt><dd>{{ $order->address }} @include('partials.order-pin')</dd></div>
                <div><dt>Nhân viên phụ trách</dt><dd>{{ $assignedStaff ? ($assignedStaff->hoten ?: $assignedStaff->tendangnhap) : 'Chưa phân công' }}</dd></div>
                <div class="ops-od-wide"><dt>Ghi chú nội bộ</dt><dd>{{ $order->internal_note ?: 'Không có' }}</dd></div>
            </dl>
            @if(!$isTerminal && $canWrite)
            <form method="post" action="{{ route('ops.action',['orders',$order->id]) }}" class="ops-form ops-form-padded" data-od-form @if(!$hasDetailsError) hidden @endif>
                @csrf
                <input type="hidden" name="action" value="details">
                <input type="hidden" name="version" value="{{ $order->version }}">
                <div class="form-grid">
                    @foreach(['name'=>'Họ tên','tel'=>'Điện thoại','email'=>'Email','address'=>'Địa chỉ'] as $key=>$label)
                    <label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$order->$key) }}" required maxlength="{{ $key==='email'?100:($key==='tel'?50:200) }}" type="{{ $key==='email'?'email':'text' }}">@error($key)<span class="field-error">{{ $message }}</span>@enderror</label>
                    @endforeach
                    <label>Nhân viên phụ trách<select name="assigned_to"><option value="">Chưa phân công</option>@foreach($staff as $a)<option value="{{ $a->tendangnhap }}" @selected(old('assigned_to',$order->assigned_to)===$a->tendangnhap)>{{ $a->hoten?:$a->tendangnhap }}</option>@endforeach</select></label>
                    <label>Ghi chú nội bộ<textarea name="internal_note" rows="2" maxlength="5000">{{ old('internal_note',$order->internal_note) }}</textarea></label>
                </div>
                <div class="ops-od-form-actions">
                    <button type="submit" class="button button-dark">Lưu thông tin</button>
                    <button type="button" class="button button-outline" data-od-edit-cancel>Hủy</button>
                </div>
            </form>
            @endif
        </section>

        {{-- Card: Lịch sử xử lý (collapsed by default) --}}
        <details class="ops-panel ops-disclosure ops-od-history">
            <summary>Lịch sử xử lý <span class="ops-od-count">{{ $events->count() }}</span></summary>
            <ol class="ops-history">
                @forelse($events as $e)
                    <li><strong>{{ $e->detail ?: $e->action }}</strong><small>{{ \App\Support\ShopSettings::time($e->created_at) }} · {{ $e->actor ?? 'Hệ thống' }}</small></li>
                @empty
                    <li>Chưa có lịch sử xử lý được ghi nhận cho đơn cũ.</li>
                @endforelse
            </ol>
        </details>
    </div>


    <div class="ops-od-col desk-detail-tools{{ $blocked || $isTerminal ? ' desk-check-money' : '' }}">
        @include('admin.operations.order-steps')
        @include('admin.operations.order-ledger')
    </div>
</div>
{{-- Modal: Sửa món (pending only) --}}
@if($order->status==='pending' && $canWrite)
<dialog class="ops-od-dialog ops-od-dialog-wide" id="od-items-dialog" aria-labelledby="od-items-title">
    <form class="ops-form" method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
        @csrf
        <input type="hidden" name="action" value="items">
        <input type="hidden" name="version" value="{{ $order->version }}">
        <div class="ops-od-dialog-head">
            <h2 id="od-items-title">Sửa món đơn #{{ $order->id }}</h2>
            <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
        </div>
        <p class="ops-od-muted">Món cũ giữ đơn giá đã chốt. Món thêm dùng giá hiện tại. Đặt 0 để bỏ món.</p>
        <div class="ops-product-picker ops-od-dialog-scroll">
            @foreach($products as $p)
                <label><span>{{ $p->tensp }}<small>{{ number_format($p->dongiamoi*1000,0,',','.') }}đ</small></span><input name="quantities[{{ $p->masp }}]" type="number" min="0" max="999" aria-label="Số lượng {{ $p->tensp }}" value="{{ old('quantities.'.$p->masp,$items->firstWhere('product_id',$p->masp)?->soluong??0) }}"></label>
            @endforeach
        </div>
        <div class="ops-od-form-actions">
            <button class="button button-dark" type="submit">Lưu món trong đơn</button>
            <button class="button button-outline" type="button" data-od-close>Hủy</button>
        </div>
    </form>
</dialog>
@endif


@include('admin.operations.order-dialogs')
@endif
@endsection
