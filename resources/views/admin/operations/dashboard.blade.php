@extends('layouts.admin')
@section('title', $title)
@php
    try {
        $chartTags = app(\Illuminate\Foundation\Vite::class)('resources/js/dashboard-charts.js');
    } catch (\Illuminate\Foundation\ViteException $exception) {
        report($exception);
        $chartTags = null;
    }
    $can = fn ($section, $ability = 'view') => \App\Support\OperationsAccess::allows($currentAccount,$section,$ability);
    $activeRange = request('range', 'today');
    $rangeQuery = array_filter(['range' => $activeRange, 'from' => request('from'), 'to' => request('to')]);
    $dashboardPayload = [
        'range' => $activeRange,
        'sales' => (int) $sales,
        'cash' => (int) $cash,
        'unpaid' => (int) $unpaid,
        'average' => (int) round($average),
        'newCustomers' => (int) $newCustomers,
        'returning' => (int) $returning,
        'pendingTotal' => (int) $pendingTotal,
        'daily' => $daily->map(fn ($d) => [
            'label' => \Carbon\Carbon::parse($d->day)->format('d/m'),
            'full' => $d->day,
            'orders' => (int) $d->orders,
            'sales' => (int) $d->sales,
        ])->values()->all(),
        'monthly' => $monthly->map(fn ($m) => [
            'label' => \Carbon\Carbon::createFromFormat('Y-m', $m->month)->format('m/Y'),
            'full' => $m->month,
            'orders' => (int) $m->orders,
            'sales' => (int) $m->sales,
        ])->values()->all(),
        'categories' => $categoryBreakdown->map(fn ($c) => [
            'label' => $c->label,
            'sales' => (int) $c->sales,
        ])->values()->all(),
        'top' => $top->take(5)->map(fn ($p) => [
            'name' => $p->tensp,
            'quantity' => (int) $p->quantity,
            'sales' => (int) $p->sales,
        ])->values()->all(),
    ];
@endphp
@push('head')
<script defer src="{{ asset('js/shift.js') }}?v={{ filemtime(public_path('js/shift.js')) }}"></script>
@endpush
@section('content')
<div class="dash-shell" data-dashboard-root data-endpoint="{{ route('admin.index', 'dashboard') }}">
    {{-- 1. Streamlined Header with Inline Time Filter + Create Order --}}
    <header class="dash-header">
        <div class="dash-header-title">
            <h1>{{ $title }}</h1>
            <p>Hàng chờ tự cập nhật. Kỳ đã chọn áp dụng cho doanh thu và biểu đồ.</p>
        </div>
        <div class="dash-header-controls">
            @if($chartTags)
            <form class="dash-range-form" method="get" action="{{ route('admin.index', 'dashboard') }}" data-dash-range-form>
                <div class="dash-range-picker">
                    <x-icon name="calendar"/>
                    <label class="sr-only" for="dash-range-select">Khoảng thời gian</label>
                    <select id="dash-range-select" name="range" data-dash-range-select>
                        <option value="today" @selected($activeRange === 'today')>Hôm nay</option>
                        <option value="week" @selected($activeRange === 'week')>7 ngày qua</option>
                        <option value="month" @selected($activeRange === 'month')>Tháng này</option>
                        <option value="year" @selected($activeRange === 'year')>Năm nay</option>
                        <option value="custom" @selected($activeRange === 'custom')>Tùy chỉnh</option>
                    </select>
                </div>
                <div class="dash-date-popover" data-dash-date-popover @if($activeRange !== 'custom') hidden @endif role="dialog" aria-label="Chọn khoảng ngày">
                    <div class="dash-date-popover-fields">
                        <label for="dash-from">Từ ngày
                            <input id="dash-from" type="date" name="from" value="{{ request('from') }}" data-dash-from>
                        </label>
                        <label for="dash-to">Đến ngày
                            <input id="dash-to" type="date" name="to" value="{{ request('to') }}" data-dash-to>
                        </label>
                    </div>
                    <div class="dash-date-popover-actions">
                        <button type="button" class="button button-outline" data-dash-popover-close>Đóng</button>
                        <button type="submit" class="button button-dark">Áp dụng</button>
                    </div>
                </div>
            </form>
            @endif
            @if($can('orders','create'))<a class="button button-dark dash-create-btn" href="{{ route('ops.create') }}"><x-icon name="plus"/><span>Tạo đơn</span></a>@endif
        </div>
    </header>

    @include('admin.operations.dashboard-queue')
    <span role="status" class="sr-only" data-shift-status></span>
    @unless($chartTags)
        <p class="ops-note" data-dashboard-fallback>Biểu đồ tạm thời không tải được. Số liệu và hàng chờ vẫn dùng được.</p>
        <form class="ops-filters" method="get" action="{{ route('admin.index', 'dashboard') }}">
            @include('admin.operations.dates')
            <button type="submit" class="button button-dark">Áp dụng</button>
        </form>
    @endunless

    {{-- Row 1: 4 Financial KPI Cards --}}
    <section class="dash-kpi-grid" aria-label="Chỉ số tài chính">
        <a class="dash-kpi-card" @if($can('orders')) data-kpi-link="completed" href="{{ route('admin.index', array_merge(['orders', 'status' => 'completed'], $rangeQuery)) }}" @endif>
            <span class="dash-kpi-label">Giá trị đơn hoàn thành</span>
            <strong class="dash-kpi-value" data-kpi="sales">{{ number_format($sales, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Đơn tạo trong khoảng đã chọn</small>
        </a>
        <a class="dash-kpi-card" @if($can('payments')) data-kpi-link="receipts" href="{{ route('admin.index', array_merge(['payments'], $rangeQuery)) }}#receipts" @endif>
            <span class="dash-kpi-label">Tiền thực thu ròng</span>
            <strong class="dash-kpi-value" data-kpi="cash">{{ number_format($cash, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Thu trừ hoàn theo ngày ghi nhận</small>
        </a>
        <a class="dash-kpi-card" @if($can('payments')) data-kpi-link="payments" href="{{ route('admin.index', array_merge(['payments'], $rangeQuery)) }}" @endif>
            <span class="dash-kpi-label">Còn phải thu</span>
            <strong class="dash-kpi-value dash-kpi-accent" data-kpi="unpaid">{{ number_format($unpaid, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Đơn hợp lệ chưa thu đủ</small>
        </a>
        <a class="dash-kpi-card" @if($can('orders')) data-kpi-link="average" href="{{ route('admin.index', array_merge(['orders', 'status' => 'completed'], $rangeQuery)) }}" @endif>
            <span class="dash-kpi-label">Trung bình / đơn</span>
            <strong class="dash-kpi-value" data-kpi="average">{{ number_format($average, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub" data-kpi="customers">{{ $newCustomers }} khách mới · {{ $returning }} quay lại</small>
        </a>
    </section>

    {{-- Row 2: Revenue Charts (2:1) --}}
    @if($chartTags)
    <section class="dash-grid-2-1" aria-label="Biểu đồ doanh thu">
        <article class="ops-panel dash-card">
            <div class="ops-panel-heading dash-card-head">
                <div>
                    <h2>Báo cáo doanh thu</h2>
                    <small class="dash-card-sub" data-chart-subtitle>Doanh thu đơn hoàn thành và số đơn theo ngày</small>
                </div>
                <div class="dash-segmented" role="group" aria-label="Chế độ xem biểu đồ">
                    <button type="button" class="is-active" data-chart-mode="daily" aria-pressed="true">Theo ngày</button>
                    <button type="button" data-chart-mode="monthly" aria-pressed="false">Theo tháng</button>
                </div>
            </div>
            <div class="dash-chart-body">
                <div class="dash-canvas-wrap" data-revenue-canvas-wrap>
                    <canvas id="dash-revenue-chart" aria-label="Biểu đồ báo cáo doanh thu"></canvas>
                </div>
                <div class="dash-chart-empty" data-revenue-empty hidden>
                    <x-icon name="chart"/>
                    <p>Chưa có dữ liệu đơn hàng trong khoảng thời gian này.</p>
                </div>
            </div>
        </article>

        <article class="ops-panel dash-card">
            <div class="ops-panel-heading dash-card-head">
                <div>
                    <h2>Tiền món trước giảm và phí</h2>
                    <small class="dash-card-sub">Tiền món − giảm giá + phí giao = giá trị đơn hoàn thành</small>
                </div>
            </div>
            <p class="shift-basis" data-basis>{{ $basis }}</p>
            <div class="dash-donut-body">
                <div class="dash-donut-wrap">
                    <canvas id="dash-category-chart" aria-label="Biểu đồ tiền món theo danh mục"></canvas>
                    <div class="dash-donut-center">
                        <span>Tổng</span>
                        <strong data-donut-total>{{ number_format($categoryBreakdown->sum('sales'), 0, ',', '.') }}đ</strong>
                    </div>
                </div>
                <ul class="dash-donut-legend" data-donut-legend>
                    @php $catTotal = max(1, (int) $categoryBreakdown->sum('sales')); @endphp
                    @forelse($categoryBreakdown as $idx => $cat)
                        <li>
                            <span class="dash-legend-dot" data-color-index="{{ $idx }}"></span>
                            <span class="dash-legend-name">{{ $cat->label }}</span>
                            <strong class="dash-legend-pct">{{ number_format($cat->sales / $catTotal * 100, 1, ',', '.') }}%</strong>
                        </li>
                    @empty
                        <li class="dash-legend-empty">Chưa có doanh thu hoàn thành để phân bổ.</li>
                    @endforelse
                </ul>
            </div>
        </article>
    </section>
    @endif

    <section aria-label="Vận hành và món bán chạy">
        <article class="ops-panel dash-card dash-side-card shift-notes">
            <div class="dash-side-section">
                <div class="ops-panel-heading dash-card-head">
                    <h2>Lưu ý ca bán</h2>
                    @if($can('inventory'))<a class="dash-text-link" href="{{ route('admin.index', 'inventory') }}">Kho món</a>@endif
                </div>
                <div class="dash-side-list">
                    @foreach($low->take(3) as $p)
                        <div class="dash-mini-row">
                            <span class="dash-mini-name">{{ $p->tensp }}</span>
                            <span class="ops-status state-{{ $p->stock === 0 ? 'cancelled' : 'pending' }}">Còn {{ $p->stock }} {{ $p->unit }}</span>
                        </div>
                    @endforeach
                    @if($low->isEmpty())
                        <p class="dash-muted-line">Chưa có món chạm ngưỡng cảnh báo tồn kho.</p>
                    @endif
                    @if($can('contacts'))<a class="dash-mini-row dash-mini-link" href="{{ route('admin.index', 'contacts') }}">
                        <span class="dash-mini-name">Khách cần hỗ trợ</span>
                        <span class="dash-mini-badge @if($support > 0) has-items @endif">{{ $support }} liên hệ</span>
                    </a>@endif
                </div>
            </div>

            <div class="dash-side-divider"></div>

            <div class="dash-side-section">
                <div class="ops-panel-heading dash-card-head">
                    <h2>Món bán chạy</h2>
                    @if($can('reports'))<a class="dash-text-link" href="{{ route('admin.index', 'reports') }}">Báo cáo</a>@endif
                </div>
                <div class="dash-side-list" data-top-list>
                    @forelse($top->take(5) as $idx => $p)
                        <div class="dash-top-row">
                            <span class="dash-top-rank">{{ $idx + 1 }}</span>
                            <div class="dash-top-info">
                                <strong>{{ $p->tensp }}</strong>
                                <small>{{ $p->quantity }} phần</small>
                            </div>
                            <strong class="numeric dash-top-sales">{{ number_format($p->sales, 0, ',', '.') }}đ</strong>
                        </div>
                    @empty
                        <p class="dash-muted-line">Chưa có món bán hoàn thành trong khoảng này.</p>
                    @endforelse
                </div>
            </div>
        </article>
    </section>

    @if($legacy && $can('orders'))
        <p class="ops-note dash-legacy-note">Có {{ $legacy }} đơn nhập cũ chưa có ngày tạo. Xem tại <a href="{{ route('admin.index', ['orders', 'range' => 'all']) }}">Đơn hàng (Tất cả)</a> để đối soát.</p>
    @endif

    <script type="application/json" id="dashboard-initial-data">{!! json_encode($dashboardPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</div>
{{ $chartTags }}
@endsection
