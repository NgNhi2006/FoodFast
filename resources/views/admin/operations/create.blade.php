@extends('layouts.admin')
@section('title',$title)
@push('head')
    <script defer src="{{ asset('js/admin-catalog.js') }}?v={{ filemtime(public_path('js/admin-catalog.js')) }}"></script>
@endpush
@section('content')
@include('admin.operations.heading',['description'=>'Đơn thủ công thu tiền khi nhận hàng (COD). Dùng giá hiện tại và kiểm tra số lượng trước khi tạo đơn chờ xác nhận.'])
@php
    $book = $deliveryAddresses ?? null;
    $defaultAddress = $book?->firstWhere('is_default', true);
    $prefill = [
        'name' => $order?->name ?? $defaultAddress?->recipient ?? $customer?->hoten,
        'tel' => $order?->tel ?? $defaultAddress?->phone ?? ($book !== null ? $customer?->phone : null),
        'address' => $order?->address ?? $defaultAddress?->full_address ?? ($book?->isEmpty() ? $customer?->default_address : null),
        'email' => $order?->email ?? $customer?->email,
    ];
@endphp
<form class="ops-form ops-panel ops-form-padded" method="post" action="{{ route('ops.store') }}">
    @csrf
    <input type="hidden" name="request_key" value="{{ old('request_key',(string)Str::uuid()) }}">
    @if($book?->isNotEmpty())
        <label class="catalog-address" hidden data-address-picker>
            Địa chỉ giao của khách
            <select data-address-select data-account="{{ $customer->getKey() }}">
                <option value="">Nhập riêng cho đơn này</option>
                @foreach($book as $address)
                    <option value="{{ $address->id }}" data-recipient="{{ $address->recipient ?: $customer->hoten }}"
                        data-phone="{{ $address->phone ?: $customer->phone }}" data-address="{{ $address->full_address }}"
                        @selected(!session()->hasOldInput() && $address->is_default)>
                        {{ $address->is_default ? 'Mặc định · ' : '' }}{{ $address->label ? $address->label.' · ' : '' }}{{ $address->full_address }}
                    </option>
                @endforeach
            </select>
            <small>Xác minh người nhận, điện thoại và địa chỉ với khách. Thay đổi ở đây chỉ áp dụng cho đơn này.</small>
        </label>
    @endif
    <div class="form-grid">
        @foreach(['name'=>'Họ tên người nhận','tel'=>'Điện thoại','address'=>'Địa chỉ giao','email'=>'Email'] as $key=>$label)
            <label>{{ $label }}
                <input name="{{ $key }}" value="{{ old($key,$prefill[$key]) }}" required maxlength="{{ $key==='email'?100:($key==='tel'?50:200) }}" type="{{ $key==='email'?'email':'text' }}">
                @error($key)<span class="field-error">{{ $message }}</span>@enderror
            </label>
        @endforeach
        <label>Tài khoản khách (nếu có)<input name="customer" value="{{ old('customer',$customer?->tendangnhap) }}" maxlength="50"></label>
        <label>Mã khuyến mại<input name="promotion_code" value="{{ old('promotion_code') }}" maxlength="50"></label>
        <label class="field-wide">Ghi chú cho bếp<textarea name="customer_note" rows="2" maxlength="2000">{{ old('customer_note',$order?->customer_note) }}</textarea></label>
    </div>
    <h2>Chọn món &amp; số lượng</h2>
    <p>Để 0 nếu không đặt món. Giá hiển thị theo đồng.</p>
    <div class="ops-product-picker">
        @foreach($products as $p)
            <label>
                <span><strong>{{ $p->tensp }}</strong><small>{{ number_format($p->dongiamoi*1000,0,',','.') }}đ · {{ $p->stock===null?'Không giới hạn':'Còn '.$p->stock.' '.$p->unit }}</small></span>
                <input aria-label="Số lượng {{ $p->tensp }}" name="quantities[{{ $p->masp }}]" type="number" min="0" max="{{ min(999,$p->stock??999) }}" value="{{ old('quantities.'.$p->masp,$selected[$p->masp]??0) }}">
            </label>
        @endforeach
    </div>
    <div class="ops-actions">
        <a href="{{ route('admin.index','orders') }}">Hủy</a>
        <button class="button button-dark" type="submit">Tạo đơn chờ xác nhận</button>
    </div>
</form>
@endsection
