@extends('layouts.admin')
@section('title',$title)
@section('content')
@if($print)
<div class="ops-print"><h1>Bếp Sớm · {{ $print==='kitchen'?'Phiếu bếp':'Phiếu giao' }} #{{ $order->id }}</h1><p>{{ \App\Support\ShopSettings::time($order->created_at) }}</p>@foreach($items as $i)<p><strong>{{ $i->soluong }} × {{ $i->tensp }}</strong></p>@endforeach<p>Ghi chú: {{ $order->customer_note ?: 'Không có' }}</p>@if($print!=='kitchen')<p>{{ $order->name }} · {{ $order->tel }}</p><p>{{ $order->address }}</p><p>Tổng đơn: {{ number_format($order->total*1000,0,',','.') }}đ · {{ \App\Support\OrderOperations::PAYMENTS[$order->payment_status] }}</p>@endif<button type="button" class="button button-dark" data-print>In phiếu</button><a href="{{ route('ops.order',$order->id) }}">Trở lại đơn</a></div>
@else
@php($paidSum = (int) $payments->sum('amount'))
@php($remainingDue = max(0, (int) $order->total * 1000 - $paidSum))
@php($orderMethod = \App\Support\OrderOperations::paymentMethodByCode((int) $order->pttt))
@php($isTerminal = in_array($order->status, ['completed', 'cancelled', 'rejected'], true))
@php($nextStates = \App\Support\OrderOperations::NEXT[$order->status] ?? [])
@php($forwardStates = array_values(array_filter($nextStates, fn ($s) => !in_array($s, ['cancelled', 'rejected'], true))))
@php($cancelStates = array_values(array_filter($nextStates, fn ($s) => in_array($s, ['cancelled', 'rejected'], true))))
@php($assignedStaff = $order->assigned_to ? $staff->firstWhere('tendangnhap', $order->assigned_to) : null)
@php($hasDetailsError = $errors->hasAny(['name', 'tel', 'email', 'address', 'assigned_to', 'internal_note']))
@php($hasPaymentError = $errors->hasAny(['amount', 'reference', 'note']))
@php($hasCancelError = $errors->has('reason'))

{{-- 1. Compact Header (1-2 lines) --}}
<header class="ops-od-header">
    <div class="ops-od-header-main">
        <a class="ops-od-back" href="{{ route('admin.index','orders') }}" data-list-back aria-label="Trở về danh sách đơn">← Danh sách đơn</a>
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
        <details class="ops-od-menu" data-od-dropdown>
            <summary class="button button-outline ops-od-btn-icon" aria-label="Thao tác khác">⋯</summary>
            <div class="ops-od-dropdown">
                <a href="{{ route('ops.create',['from'=>$order->id]) }}">Tạo lại đơn</a>
            </div>
        </details>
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
                @if($order->status==='pending')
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
            <div class="ops-od-note-row">
                <strong>Khách ghi chú:</strong>
                <span>{{ $order->customer_note ?: 'Không có' }}</span>
                @if($order->cancel_reason)
                    <span class="ops-od-cancel-reason"><strong>Lý do kết thúc:</strong> {{ $order->cancel_reason }}</span>
                @endif
            </div>
        </section>

        {{-- Card: Người nhận & phân công (read-only default) --}}
        <section class="ops-panel" data-od-recipient>
            <div class="ops-panel-heading">
                <h2>Người nhận &amp; phân công</h2>
                @unless($isTerminal)
                    <button type="button" class="button button-outline ops-od-btn-sm" data-od-edit-toggle @if($hasDetailsError) hidden @endif>Chỉnh sửa</button>
                @endunless
            </div>
            <dl class="ops-od-readonly" data-od-view @if($hasDetailsError) hidden @endif>
                <div><dt>Họ tên</dt><dd>{{ $order->name }}</dd></div>
                <div><dt>Số điện thoại</dt><dd>{{ $order->tel }}</dd></div>
                <div class="ops-od-wide"><dt>Địa chỉ</dt><dd>{{ $order->address }} @include('partials.order-pin')</dd></div>
                <div><dt>Nhân viên phụ trách</dt><dd>{{ $assignedStaff ? ($assignedStaff->hoten ?: $assignedStaff->tendangnhap) : 'Chưa phân công' }}</dd></div>
                <div class="ops-od-wide"><dt>Ghi chú nội bộ</dt><dd>{{ $order->internal_note ?: 'Không có' }}</dd></div>
            </dl>
            @unless($isTerminal)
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
            @endunless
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

    {{-- 3. Right Column --}}
    <div class="ops-od-col">
        {{-- Card: Cập nhật xử lý --}}
        <section class="ops-panel">
            <div class="ops-panel-heading"><h2>{{ $forwardStates ? 'Bước tiếp theo' : 'Trạng thái đơn' }}</h2></div>
            <div class="ops-panel-copy ops-od-actions-body">
                @if(!$forwardStates && !$cancelStates)
                    <p class="ops-od-muted">Đơn đã kết thúc. Lịch sử và chứng từ được giữ để đối soát.</p>
                @else
                    @if($forwardStates)
                        @if((int) $order->pttt === \App\Support\OrderOperations::PREPAY && $remainingDue > 0)
                            <strong class="ops-od-due">Đơn trả trước còn thiếu tiền. Kiểm tra chuyển khoản trước khi xử lý.</strong>
                        @endif
                        @php($primaryNext = $forwardStates[0])
                        @php($primaryLabel = match($primaryNext){ 'confirmed' => 'Xác nhận đơn', 'preparing' => 'Bắt đầu chuẩn bị', 'ready' => 'Báo sẵn sàng giao', 'delivering' => 'Bắt đầu giao', 'completed' => 'Hoàn thành đơn', default => \App\Support\OrderOperations::STATUSES[$primaryNext] ?? $primaryNext })
                        <form class="ops-transition" method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
                            @csrf
                            <input type="hidden" name="action" value="transition">
                            <input type="hidden" name="status" value="{{ $primaryNext }}">
                            <input type="hidden" name="version" value="{{ $order->version }}">
                            <button class="button button-dark ops-od-primary-btn" type="submit">{{ $primaryLabel }}</button>
                        </form>
                        @if(count($forwardStates) > 1)
                            <div class="ops-od-extra-states">
                                @foreach(array_slice($forwardStates, 1) as $extraNext)
                                    <form method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="transition">
                                        <input type="hidden" name="status" value="{{ $extraNext }}">
                                        <input type="hidden" name="version" value="{{ $order->version }}">
                                        <button class="button button-outline ops-od-btn-sm" type="submit">{{ \App\Support\OrderOperations::STATUSES[$extraNext] }}</button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if($cancelStates)
                        <button type="button" class="button button-outline danger ops-od-cancel-trigger" data-od-open="od-cancel-dialog">{{ count($cancelStates) > 1 ? 'Hủy / Từ chối' : 'Hủy đơn' }}</button>
                    @endif
                @endif
            </div>
        </section>

        {{-- Card: Thu / hoàn tiền --}}
        @if(\App\Support\OperationsAccess::allows($currentAccount,'payments','collect'))
        <section class="ops-panel">
            <div class="ops-panel-heading"><h2>Đối soát tiền</h2></div>
            <div class="ops-panel-copy ops-od-pay-summary">
                <dl class="ops-od-pay-dl">
                    <div><dt>Phương thức</dt><dd><strong>{{ $orderMethod['title'] }}</strong></dd></div>
                    <div><dt>Đã thu ròng</dt><dd><strong class="ops-od-money">{{ number_format($paidSum,0,',','.') }}đ</strong></dd></div>
                    @if($remainingDue > 0 && !in_array($order->status,['cancelled','rejected']))
                        <div><dt>Còn phải thu</dt><dd><strong class="ops-od-due">{{ number_format($remainingDue,0,',','.') }}đ</strong></dd></div>
                    @endif
                </dl>

                @if($remainingDue > 0 && !in_array($order->status,['cancelled','rejected']))
                    <form class="ops-transition" method="post" action="{{ route('ops.action',['orders',$order->id]) }}" data-confirm="Xác nhận đơn #{{ $order->id }} đã thanh toán đủ {{ number_format($remainingDue,0,',','.') }}đ?">
                        @csrf
                        <input type="hidden" name="action" value="payment">
                        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                        <input type="hidden" name="amount" value="{{ $remainingDue }}">
                        <input type="hidden" name="note" value="Xác nhận đã nhận đủ tiền thực tế">
                        <button class="button button-outline ops-od-primary-btn" type="submit">Ghi nhận đã thu đủ ({{ number_format($remainingDue,0,',','.') }}đ)</button>
                    </form>
                @endif

                <button type="button" class="button button-outline ops-od-pay-trigger" data-od-open="od-payment-dialog">Ghi nhận thu / hoàn tiền</button>
            </div>
            @if($payments->isNotEmpty())
                <ol class="ops-history ops-od-tx-list">
                    @foreach($payments as $p)
                        <li>
                            <div class="ops-od-tx-row">
                                <strong>{{ number_format($p->amount,0,',','.') }}đ</strong>
                                <small>{{ \App\Support\ShopSettings::time($p->created_at,'d/m H:i') }} · {{ $p->actor }}</small>
                            </div>
                            @if($p->reference || $p->note)<span>{{ trim(($p->reference ?? '').($p->reference && $p->note ? ' · ' : '').($p->note ?? '')) }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
        @endif
    </div>
</div>

{{-- Modal: Sửa món (pending only) --}}
@if($order->status==='pending')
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

{{-- Modal: Hủy / Từ chối --}}
@if($cancelStates)
<dialog class="ops-od-dialog" id="od-cancel-dialog" aria-labelledby="od-cancel-title" @if($hasCancelError) data-od-autoopen @endif>
    <form class="ops-form" method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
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
        <p class="ops-od-muted">Đơn chưa bắt đầu chuẩn bị sẽ được hoàn số lượng. Lịch sử vẫn được giữ nguyên.</p>
        <div class="ops-od-form-actions">
            <button class="button button-outline danger" type="submit">Xác nhận</button>
            <button class="button button-outline" type="button" data-od-close>Đóng</button>
        </div>
    </form>
</dialog>
@endif

{{-- Modal: Ghi nhận thu / hoàn tiền --}}
@if(\App\Support\OperationsAccess::allows($currentAccount,'payments','collect'))
<dialog class="ops-od-dialog" id="od-payment-dialog" aria-labelledby="od-payment-title" @if($hasPaymentError) data-od-autoopen @endif>
    <form class="ops-form" method="post" action="{{ route('ops.action',['orders',$order->id]) }}">
        @csrf
        <input type="hidden" name="action" value="payment">
        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
        <div class="ops-od-dialog-head">
            <h2 id="od-payment-title">Ghi nhận thu / hoàn tiền</h2>
            <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
        </div>
        <p class="ops-od-muted">Đã thu ròng {{ number_format($paidSum,0,',','.') }}đ. Nhập số âm nếu hoàn tiền.</p>
        <label>Số tiền (đồng)<input name="amount" type="number" required step="1" min="-2000000000" max="2000000000" value="{{ old('amount',$remainingDue) }}">@error('amount')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Mã tham chiếu / phiếu thu<input name="reference" maxlength="100" value="{{ old('reference') }}">@error('reference')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label>Ghi chú (bắt buộc khi hoàn)<textarea name="note" rows="2" maxlength="2000">{{ old('note') }}</textarea>@error('note')<span class="field-error">{{ $message }}</span>@enderror</label>
        <div class="ops-od-form-actions">
            <button class="button button-dark" type="submit">Lưu chứng từ</button>
            <button class="button button-outline" type="button" data-od-close>Hủy</button>
        </div>
    </form>
</dialog>
@endif
@endif
@endsection
