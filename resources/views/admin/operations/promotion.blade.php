@extends('layouts.admin')
@section('title',$title)
@section('content')@include('admin.operations.heading',['description'=>'Điều kiện mới áp dụng cho đơn đặt sau khi lưu. Giảm giá của đơn đã chốt được giữ nguyên.'])<div class="ops-panel">@include('admin.operations.promotion-form')</div>@endsection
