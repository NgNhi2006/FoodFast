@extends('layouts.admin')
@section('title', $title)
@php
    try {
        $chartTags = app(\Illuminate\Foundation\Vite::class)('resources/js/dashboard-charts.js');
    } catch (\Illuminate\Foundation\ViteException $exception) {
        report($exception);
        $chartTags = null;
    }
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
@section('content')
<div class="dash-shell" data-dashboard-root data-endpoint="{{ route('admin.index', 'dashboard') }}">
    {{-- 1. Streamlined Header with Inline Time Filter + Create Order --}}
    <header class="dash-header">
        <div class="dash-header-title">
            <h1>{{ $title }}</h1>
            <p>Theo dõi vận hành, doanh thu và việc cần xử lý trong ca.</p>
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
            <a class="button button-dark dash-create-btn" href="{{ route('ops.create') }}"><x-icon name="plus"/><span>Tạo đơn</span></a>
        </div>
    </header>

    {{-- 2. Slim Alert Bar (hidden completely when pending == 0) --}}
    <div class="dash-alert-bar" data-dash-alert-bar @if($pendingTotal <= 0) hidden @endif role="status">
        <div class="dash-alert-copy">
            <x-icon name="alert"/>
            <span>Có <strong data-dash-pending-count>{{ $pendingTotal }}</strong> đơn hàng mới đang chờ xác nhận.</span>
        </div>
        <a class="button button-dark dash-alert-btn" href="{{ route('admin.index', ['orders', 'status' => 'pending']) }}">Xử lý ngay <x-icon name="arrow"/></a>
    </div>

    @unless($chartTags)
        <p class="ops-note" data-dashboard-fallback>Biểu đồ tạm thời không tải được. Số liệu và hàng chờ vẫn dùng được.</p>
        <form class="ops-filters" method="get" action="{{ route('admin.index', 'dashboard') }}">
            @include('admin.operations.dates')
            <button type="submit" class="button button-dark">Áp dụng</button>
        </form>
    @endunless

    {{-- Row 1: 4 Financial KPI Cards --}}
    <section class="dash-kpi-grid" aria-label="Chỉ số tài chính">
        <a class="dash-kpi-card" data-kpi-link="completed" href="{{ route('admin.index', array_merge(['orders', 'status' => 'completed'], $rangeQuery)) }}">
            <span class="dash-kpi-label">Giá trị đơn hoàn thành</span>
            <strong class="dash-kpi-value" data-kpi="sales">{{ number_format($sales, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Đơn tạo trong khoảng đã chọn</small>
        </a>
        <a class="dash-kpi-card" data-kpi-link="receipts" href="{{ route('admin.index', array_merge(['payments'], $rangeQuery)) }}#receipts">
            <span class="dash-kpi-label">Tiền thực thu ròng</span>
            <strong class="dash-kpi-value" data-kpi="cash">{{ number_format($cash, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Thu trừ hoàn theo ngày ghi nhận</small>
        </a>
        <a class="dash-kpi-card" data-kpi-link="payments" href="{{ route('admin.index', array_merge(['payments'], $rangeQuery)) }}">
            <span class="dash-kpi-label">Còn phải thu</span>
            <strong class="dash-kpi-value dash-kpi-accent" data-kpi="unpaid">{{ number_format($unpaid, 0, ',', '.') }}đ</strong>
            <small class="dash-kpi-sub">Đơn hợp lệ chưa thu đủ</small>
        </a>
        <a class="dash-kpi-card" data-kpi-link="average" href="{{ route('admin.index', array_merge(['orders', 'status' => 'completed'], $rangeQuery)) }}">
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
                    <h2>Cơ cấu doanh thu</h2>
                    <small class="dash-card-sub">Theo danh mục món ăn</small>
                </div>
            </div>
            <div class="dash-donut-body">
                <div class="dash-donut-wrap">
                    <canvas id="dash-category-chart" aria-label="Biểu đồ cơ cấu doanh thu theo danh mục"></canvas>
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

    {{-- Row 3: Actionable Orders + Shift Notes & Top Items (2:1) --}}
    <section class="dash-grid-2-1" aria-label="Vận hành và món bán chạy">
        <article class="ops-panel dash-card">
            <div class="ops-panel-heading dash-card-head dash-attention-head">
                <div class="dash-attention-title">
                    <h2>Cần xử lý ngay</h2>
                    <div class="dash-status-pills" aria-label="Trạng thái đơn đang hoạt động">
                        <a class="dash-pill state-pending" href="{{ route('admin.index', ['orders', 'status' => 'pending']) }}">
                            Chờ xác nhận <strong data-pill="pending">{{ $liveCounts['pending'] ?? 0 }}</strong>
                        </a>
                        <a class="dash-pill state-preparing" href="{{ route('admin.index', ['orders', 'status' => 'preparing']) }}">
                            Đang chuẩn bị <strong data-pill="preparing">{{ $liveCounts['preparing'] ?? 0 }}</strong>
                        </a>
                        <a class="dash-pill state-ready" href="{{ route('admin.index', ['orders', 'status' => 'ready']) }}">
                            Sẵn sàng giao <strong data-pill="ready">{{ $liveCounts['ready'] ?? 0 }}</strong>
                        </a>
                        <a class="dash-pill state-delivering" href="{{ route('admin.index', ['orders', 'status' => 'delivering']) }}">
                            Đang giao <strong data-pill="delivering">{{ $liveCounts['delivering'] ?? 0 }}</strong>
                        </a>
                    </div>
                </div>
                <a class="dash-text-link" href="{{ route('admin.index', 'orders') }}">Tất cả đơn</a>
            </div>
            <div class="dash-attention-list">
                @forelse($attention as $o)
                    <a class="ops-work-row dash-work-row" href="{{ route('ops.order', $o->id) }}">
                        <div>
                            <strong>#{{ $o->id }} · {{ $o->name }}</strong>
                            <small>{{ $o->created_at ? \App\Support\ShopSettings::time($o->created_at, 'd/m H:i') : 'Đơn cũ chưa có ngày tạo' }} · {{ number_format($o->total * 1000, 0, ',', '.') }}đ</small>
                        </div>
                        @include('admin.operations.status', ['status' => $o->status])
                    </a>
                @empty
                    <div class="dash-compact-empty">
                        <x-icon name="check"/>
                        <div>
                            <strong>Tất cả đơn đã được xử lý</strong>
                            <p>Đơn hàng mới sẽ hiển thị tại đây để bạn tiếp nhận ngay.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </article>

        <article class="ops-panel dash-card dash-side-card">
            <div class="dash-side-section">
                <div class="ops-panel-heading dash-card-head">
                    <h2>Lưu ý ca bán</h2>
                    <a class="dash-text-link" href="{{ route('admin.index', 'inventory') }}">Kho món</a>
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
                    <a class="dash-mini-row dash-mini-link" href="{{ route('admin.index', 'contacts') }}">
                        <span class="dash-mini-name">Khách cần hỗ trợ</span>
                        <span class="dash-mini-badge @if($support > 0) has-items @endif">{{ $support }} liên hệ</span>
                    </a>
                </div>
            </div>

            <div class="dash-side-divider"></div>

            <div class="dash-side-section">
                <div class="ops-panel-heading dash-card-head">
                    <h2>Món bán chạy</h2>
                    <a class="dash-text-link" href="{{ route('admin.index', 'reports') }}">Báo cáo</a>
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

    @if($legacy)
        <p class="ops-note dash-legacy-note">Có {{ $legacy }} đơn nhập cũ chưa có ngày tạo. Xem tại <a href="{{ route('admin.index', ['orders', 'range' => 'all']) }}">Đơn hàng (Tất cả)</a> để đối soát.</p>
    @endif

    <script type="application/json" id="dashboard-initial-data">{!! json_encode($dashboardPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</div>
{{ $chartTags }}
@endsection
