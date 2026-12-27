@extends('layouts.admin')
@section('title',$title)
@include('admin.operations.order-assets')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/reconcile.css') }}?v={{ filemtime(public_path('css/reconcile.css')) }}">
@endpush
@php
    $reportName = \App\Support\OperationsReport::TYPES[$type];
    $canExport = \App\Support\OperationsAccess::allows($currentAccount,'reports','export');
    $fromLocal = $from?->copy()->setTimezone('Asia/Ho_Chi_Minh');
    $toLocal = $to?->copy()->setTimezone('Asia/Ho_Chi_Minh');
    $period = !$fromLocal ? 'Tất cả thời gian' : ($fromLocal->isSameDay($toLocal)
        ? $fromLocal->format('d/m/Y') : $fromLocal->format('d/m/Y').' – '.$toLocal->format('d/m/Y'));
    // Resolve relative dates now so an export after midnight still uses the displayed period.
    $rangeParams = $fromLocal ? ['range'=>'custom','from'=>$fromLocal->toDateString(),'to'=>$toLocal->toDateString()] : ['range'=>'all'];
    $receiptUrl = route('admin.index', ['reports','type'=>'receipts'] + $rangeParams);
    $scope = match ($type) {
        'receipts' => 'Theo ngày ghi phiếu. Số âm là tiền đã hoàn.',
        'inventory' => 'Số lượng hiện tại, không phụ thuộc bộ lọc ngày.',
        'promotions' => 'Theo ngày tạo đơn, gồm cả đơn hủy và từ chối.',
        'customers' => 'Theo ngày tạo đơn đã hoàn thành của tài khoản khách.',
        'items' => 'Tiền món đã giao trước giảm giá, chưa gồm phí giao. Lọc theo ngày tạo đơn.',
        'cancellations' => 'Theo ngày tạo đơn đã hủy hoặc bị từ chối.',
        default => 'Theo ngày tạo đơn. Đã thu ròng tính cả phiếu ngoài kỳ.',
    };
@endphp
@section('actions')
    @if($type !== 'receipts')
        <a class="button button-outline" href="{{ $receiptUrl }}">Đối chiếu cuối ca</a>
    @endif
@endsection
@section('content')
<div class="reconcile-page" data-order-list="reports">
    @include('admin.operations.heading',['description'=>'Xem báo cáo theo giờ Việt Nam. Số liệu được tính khi tải trang.'])
    <form method="get" class="ops-filters report-filters">
        <label>Loại báo cáo
            <select name="type">
                @foreach(\App\Support\OperationsReport::TYPES as $key=>$label)
                    <option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @include('admin.operations.dates')
        <button class="button button-dark" type="submit">Xem báo cáo</button>
    </form>
    @if($reconciliation)
        @include('admin.operations.reconciliation')
    @else
        <div class="ops-ledger">
            <div><span>Doanh số đơn hoàn thành</span><strong>{{ number_format($sales,0,',','.') }}đ</strong></div>
            <div><span>Thu ròng theo ngày ghi phiếu</span><strong>{{ number_format($cash,0,',','.') }}đ</strong></div>
            <div><span>Đơn hủy / từ chối</span><strong>{{ ($counts['cancelled']??0)+($counts['rejected']??0) }}</strong></div>
            <div><span>Khách mua mới / quay lại</span><strong>{{ $newCustomers }} / {{ $returning }}</strong></div>
        </div>
    @endif
    <section class="ops-panel" id="report-results" aria-labelledby="report-name">
        <div class="ops-panel-heading reconcile-result">
            <div>
                <h2 id="report-name">{{ $reportName }}</h2>
                <p id="report-scope" data-report-scope>
                    {{ $type === 'inventory' ? 'Lúc '.$asOf->format('H:i:s d/m/Y') : $period }}
                    · {{ $reportRows->count() }} dòng
                    @if($reportRows->count() > 100) · Đang hiện 100 dòng đầu @endif
                </p>
            </div>
            @if($canExport)
                <a class="button button-outline" href="{{ route('ops.export',['type'=>$type] + $rangeParams) }}"
                   data-export-report="{{ $type }}" aria-describedby="report-name report-scope report-basis">Xuất CSV</a>
            @endif
        </div>
        <p class="reconcile-copy" id="report-basis">
            {{ $scope }}
            @if($canExport) CSV lấy đủ các dòng theo bộ lọc đã áp dụng tại thời điểm xuất. @endif
        </p>
        @include('admin.operations.report-grid', [
            'gridType'=>$type, 'gridRows'=>$reportRows->take(100), 'gridColumns'=>$columns, 'gridLabel'=>'Chi tiết báo cáo',
        ])
    </section>
    @include('admin.operations.report-data')
</div>
@endsection
