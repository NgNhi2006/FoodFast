@extends('layouts.admin')
@section('title',$title)
@section('actions')<a class="button button-dark" href="{{ route('ops.create') }}"><x-icon name="plus"/>Tạo đơn thủ công</a>@endsection
@section('content')
@include('admin.operations.heading',['description'=>'Tiếp nhận, phân công và theo dõi từng đơn đến khi giao xong.'])
<div class="ops-note ops-actions" data-order-queue data-url="{{ route('admin.index', 'orders') }}"
     data-latest-id="{{ $orderQueue['latestId'] }}" data-pending="{{ $orderQueue['pending'] }}">
    <span role="status" data-order-queue-message>Có {{ $orderQueue['pending'] }} đơn chờ xác nhận trong cửa hàng.</span>
    <a class="button button-outline" href="{{ request()->fullUrl() }}">Làm mới danh sách</a>
</div>
@include('admin.operations.order-filters')
<p class="ops-result">{{ $rows->total() }} đơn phù hợp · đơn hủy vẫn được giữ để đối soát</p>
@include('admin.operations.order-table')
@endsection
