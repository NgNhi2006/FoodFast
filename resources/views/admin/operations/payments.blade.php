@extends('layouts.admin')
@section('title',$title)
@include('admin.operations.order-assets')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/reconcile.css') }}?v={{ filemtime(public_path('css/reconcile.css')) }}">
@endpush
@php
    $periodParams = ['range'=>request('range','all')] + request()->only('from','to');
    $canReview = \App\Support\OperationsAccess::allows($currentAccount,'reports');
    $canCollect = \App\Support\OperationsAccess::allows($currentAccount,'payments','collect');
@endphp
@section('actions')
    @if($canReview)
        <a href="{{ route('admin.index',['reports','type'=>'receipts']+($periodParams['range']==='all' ? ['range'=>'today'] : $periodParams)) }}" class="button button-outline">
            {{ $periodParams['range'] === 'all' ? 'Đối chiếu hôm nay' : 'Đối chiếu cuối ca' }}
        </a>
    @endif
@endsection
@section('content')
<div class="reconcile-page reconcile-payments">
    @include('admin.operations.heading',['description'=>$canCollect
        ? 'Kiểm tra tiền thực nhận hoặc đã hoàn trước khi ghi phiếu. Hoàn thành đơn không tự ghi thu.'
        : 'Tra cứu đơn và chứng từ. Hoàn thành đơn không tự ghi thu.'])
    @include('admin.operations.order-filters')
    <p class="ops-result">{{ $rows->total() }} đơn · <a href="#receipts">Sổ thu / hoàn</a></p>
    @include('admin.operations.order-table')
    <section class="ops-panel" id="receipts" tabindex="-1">
        <div class="ops-panel-heading">
            <h2>Sổ thu / hoàn tiền thực tế</h2>
            @if($canReview)
                <a href="{{ route('admin.index',['reports','type'=>'receipts']+$periodParams) }}">Xem báo cáo phiếu</a>
            @endif
        </div>
        <p class="reconcile-copy">Tối đa 100 phiếu mới nhất theo ngày ghi nhận. Sổ dùng chung khoảng ngày, độc lập với tìm kiếm, trạng thái đơn và phương thức ở trên. Số âm là tiền đã hoàn.</p>
        @include('admin.operations.report-grid', [
            'gridType'=>'ledger','gridLabel'=>'Sổ thu tiền',
            'gridColumns'=>['Chứng từ','Đơn','Thời gian','Số tiền (VND)','Người ghi nhận','Tham chiếu','Ghi chú'],
            'gridRows'=>$receipts->map(fn ($p) => [
                $p->id, $p->bill_id, \App\Support\ShopSettings::time($p->created_at), $p->amount, $p->actor, $p->reference, $p->note,
            ]),
        ])
    </section>
</div>
@endsection
