@extends('layouts.admin')
@section('title',$title)
@section('content')
@php($activeKitchenCount = $kitchenCounts['preparing'] ?? 0)
<header class="kds-header">
    <div class="kds-header-title">
        <div class="kds-title-row">
            <h1>{{ $title }}</h1>
            <span class="kds-count-badge" data-kds-header-count>{{ $activeKitchenCount }} đơn</span>
        </div>
        <p>Đơn đã xác nhận, xếp theo thứ tự thời gian. Tự động kiểm tra mỗi 20 giây.</p>
    </div>
    <div class="ops-actions">
        <button type="button" class="button button-outline" data-kitchen-sound aria-pressed="false">Âm báo: tắt</button>
        <a class="button button-dark" href="{{ route('admin.index','kitchen') }}">Làm mới</a>
    </div>
</header>

<p class="ops-note kds-status-bar" data-kitchen-update role="status">
    {{ $activeKitchenCount }} đơn cần bếp xử lý · cập nhật {{ now('Asia/Ho_Chi_Minh')->format('H:i:s') }}. Khi có thay đổi, trang sẽ báo để bạn tải lại.
</p>

<nav class="kds-tabs" aria-label="Lọc trạng thái bếp" data-kds-tabs>
    <button type="button" class="kds-tab is-active" data-kds-filter="all" aria-pressed="true">
        Tất cả <span data-kds-count="all">{{ $kitchenCounts['all'] ?? $rows->count() }}</span>
    </button>
    <button type="button" class="kds-tab" data-kds-filter="preparing" aria-pressed="false">
        Đang chuẩn bị <span data-kds-count="preparing">{{ $kitchenCounts['preparing'] ?? 0 }}</span>
    </button>
    <button type="button" class="kds-tab" data-kds-filter="delivering" aria-pressed="false">
        Chờ giao hàng <span data-kds-count="delivering">{{ $kitchenCounts['delivering'] ?? 0 }}</span>
    </button>
</nav>

<div class="kds-toast" data-kds-toast role="status" aria-live="polite" hidden></div>

<div class="kds-grid" data-kitchen data-signature="{{ hash('sha256',json_encode([$rows,$items])) }}">
    @foreach($rows as $o)
        @php($orderCode = \App\Support\OrderOperations::orderCode($o))
        @php($tabGroup = in_array($o->status, ['confirmed', 'preparing']) ? 'preparing' : $o->status)
        @php($statusLabel = match($o->status){ 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'delivering' => 'Chờ giao hàng', default => \App\Support\OrderOperations::STATUSES[$o->status] ?? $o->status })
        @php($waitMinutes = $o->created_at ? max(0, (int) floor(\Carbon\Carbon::parse($o->created_at)->diffInMinutes(now()))) : null)
        @php($noteText = trim((string) ($o->customer_note ?? '')))
        @php($noteLabel = $noteText !== '' ? (preg_match('/^\d{1,3}$/', $noteText) ? 'Bàn số: '.$noteText : 'Ghi chú: '.$noteText) : '')
        @php($orderItems = $items->where('idbill', $o->id))

        <article class="kds-card is-{{ $o->status }}" data-kds-card data-kds-id="{{ $o->id }}" data-kds-code="{{ $orderCode }}" data-kds-group="{{ $tabGroup }}">
            <header class="kds-card-head">
                <h2 class="kds-card-code">
                    <x-icon name="receipt"/>
                    <span>Mã đơn hàng: <strong>{{ $orderCode }}</strong></span>
                </h2>
                <span class="kds-badge state-{{ $o->status }}" data-kds-badge>
                    <span class="kds-dot" aria-hidden="true"></span>
                    <span data-kds-badge-text>{{ $statusLabel }}</span>
                </span>
            </header>

            <div class="kds-meta">
                @if($o->status === 'completed')
                    <span class="kds-meta-pill is-done" data-kds-time-pill>Đã xong</span>
                @elseif($waitMinutes !== null)
                    <span class="kds-meta-pill is-wait" data-kds-time-pill>Đã chờ {{ $waitMinutes }} phút</span>
                @else
                    <span class="kds-meta-pill" data-kds-time-pill>Chưa có thời gian</span>
                @endif
                @if($noteLabel !== '')
                    <span class="kds-meta-pill is-note" title="{{ $noteText }}">{{ $noteLabel }}</span>
                @endif
            </div>

            <ul class="kds-items">
                @foreach($orderItems as $idx => $i)
                    @php($itemKey = 'kds-item-'.$o->id.'-'.($i->id ?? $idx))
                    <li>
                        <label class="kds-item-label">
                            <input type="checkbox" class="kds-item-check" data-kds-check="{{ $itemKey }}">
                            <span class="kds-qty">{{ $i->soluong }}x</span>
                            <span class="kds-item-name">{{ $i->tensp }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>

            <footer class="kds-card-foot" data-kds-foot>
                @if($o->status === 'confirmed')
                    <form method="post" action="{{ route('ops.action',['kitchen',$o->id]) }}" class="kds-action-form" data-kds-transition>
                        @csrf
                        <input type="hidden" name="action" value="transition">
                        <input type="hidden" name="version" value="{{ $o->version }}">
                        <input type="hidden" name="status" value="preparing">
                        <button type="submit" class="button button-dark kds-action-btn">
                            <x-icon name="flame"/>
                            <span>Bắt đầu chuẩn bị</span>
                        </button>
                    </form>
                @elseif($o->status === 'preparing' || $o->status === 'delivering')
                    <form method="post" action="{{ route('ops.action',['kitchen',$o->id]) }}" class="kds-action-form" data-kds-transition>
                        @csrf
                        <input type="hidden" name="action" value="transition">
                        <input type="hidden" name="version" value="{{ $o->version }}">
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="button button-dark kds-action-btn">
                            <x-icon name="check"/>
                            <span>{{ $o->status === 'preparing' ? 'Đã xong · Hoàn thành đơn' : 'Xác nhận đã hoàn thành' }}</span>
                        </button>
                    </form>
                @else
                    <div class="kds-done-state is-completed"><x-icon name="check"/><span>Đã hoàn thành</span></div>
                @endif
            </footer>
        </article>
    @endforeach

    <div class="kds-empty" data-kds-empty @if($rows->isNotEmpty()) hidden @endif>
        <x-icon name="box"/>
        <h2>Bếp chưa có đơn trong mục này</h2>
        <p>Đơn mới được xác nhận sẽ xuất hiện tại đây. Trang tự kiểm tra cập nhật mỗi 20 giây.</p>
    </div>
</div>
@endsection
