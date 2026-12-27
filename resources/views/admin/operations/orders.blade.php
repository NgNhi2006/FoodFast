@extends('layouts.admin')
@section('title',$title)
@section('content')
@include('admin.operations.order-assets')
<div class="order-desk" data-order-queue data-url="{{ route('admin.index', 'orders') }}"
     data-latest-id="{{ $orderQueue['latestId'] }}" data-pending="{{ $orderQueue['pending'] }}"
     data-revision="{{ $orderQueue['revision'] ?? '' }}">
    <header class="desk-top">
        <h1>{{ $title }}</h1>
        @if(\App\Support\OperationsAccess::allows($currentAccount,'orders','create'))
            <a class="button button-outline" href="{{ route('ops.create') }}"><x-icon name="plus"/>Tạo đơn thủ công</a>
        @endif
    </header>
    <div class="desk-layout">
        <section class="desk-body" aria-label="Danh sách đơn">
            @include('admin.operations.order-filters')
            <div class="desk-live">
                <span role="status" data-order-queue-message>
                    <a href="{{ route('admin.index',['orders','status'=>'pending']) }}" data-pending-link>{{ $orderQueue['pending'] }} chờ xác nhận</a>
                    <span data-sync> · Toàn cửa hàng</span>
                </span>
                <a class="desk-refresh" href="{{ request()->fullUrl() }}" data-refresh>Làm mới</a>
            </div>
            <div data-results>
                <div class="desk-count">
                    <span>{{ $rows->total() }} đơn phù hợp</span>
                    @if(request('status')==='pending')
                        @php($newest = request('sort') === 'newest')
                        <a href="{{ request()->fullUrlWithQuery(['sort'=>$newest?'oldest':'newest','page'=>null]) }}"
                           aria-label="Đổi thứ tự sang {{ $newest?'ưu tiên đơn đủ điều kiện cũ nhất':'đơn mới nhất' }}">
                            {{ $newest?'Mới nhất trước':'Đủ điều kiện, cũ nhất trước' }} <x-icon name="chevron-down"/>
                        </a>
                    @endif
                </div>
                @include('admin.operations.order-table')
            </div>
        </section>
        <section class="desk-panel" data-panel aria-label="Chi tiết nhanh" tabindex="-1" hidden></section>
    </div>
    <div class="desk-toast" data-desk-toast role="status" hidden></div>
</div>
@endsection
