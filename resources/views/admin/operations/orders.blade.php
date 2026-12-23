@extends('layouts.admin')
@section('title',$title)
@section('actions')<a class="button button-dark" href="{{ route('ops.create') }}"><x-icon name="plus"/>Tạo đơn thủ công</a>@endsection
@section('content')@include('admin.operations.heading',['description'=>'Tiếp nhận, phân công và theo dõi từng đơn đến khi giao xong.'])@include('admin.operations.order-filters')<p class="ops-result">{{ $rows->total() }} đơn phù hợp · đơn hủy vẫn được giữ để đối soát</p>@include('admin.operations.order-table')@endsection
