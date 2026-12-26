@extends('auth.account-layout')
@section('title','Địa chỉ của tôi · Bếp Sớm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/addresses.css') }}?v={{ filemtime(public_path('css/addresses.css')) }}">
@if(!config('services.google_maps.browser_key'))
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <script defer src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endif
<script defer src="{{ asset('js/addresses.js') }}?v={{ filemtime(public_path('js/addresses.js')) }}"></script>
@endpush
@section('account-content')
@php
    $cart = request('from') === 'cart' || old('return_to') === 'cart';
    $labels = ['home'=>'Nhà riêng','office'=>'Văn phòng','other'=>'Khác'];
    $fields = ['recipient','phone','area','detail','latitude','longitude','label','is_default'];
@endphp
<section class="ac-panel">
    <header class="ac-heading">
        <div><h1>Địa chỉ của tôi</h1><p>Địa chỉ mặc định được tự điền khi đặt món.</p></div>
        <button type="button" class="ac-primary" data-address="new" data-values="{{ json_encode(['recipient'=>$account->hoten,'phone'=>$account->phone,'label'=>'home','is_default'=>$addresses->isEmpty()]) }}"><x-icon name="plus"/>Thêm địa chỉ</button>
    </header>
    @forelse($addresses as $address)
        <article class="ac-body addr-row">
            <div>
                <h2>{{ $address->recipient }} <span>{{ $address->phone ?: 'Chưa có số điện thoại' }}</span></h2>
                <p>{{ $address->detail }} @if($address->area)<br>{{ $address->area }}@endif</p>
                <div class="addr-tags">
                    @if($address->is_default)<strong>Mặc định</strong>@endif
                    {{ $labels[$address->label] }}
                    @if($address->latitude !== null)
                        <a class="ac-link" target="_blank" rel="noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ $address->latitude }},{{ $address->longitude }}"><x-icon name="pin"/>Google Maps</a>
                    @endif
                </div>
            </div>
            <div class="addr-actions">
                <button class="ac-link" type="button" data-address="{{ $address->id }}" data-url="{{ route('account.addresses.update',$address->id) }}" data-values="{{ json_encode($address->only($fields)) }}">Cập nhật</button>
                <form method="post" action="{{ route('account.addresses.destroy',$address->id) }}" data-confirm="Xóa địa chỉ này? Các đơn đã đặt vẫn giữ nguyên địa chỉ.">
                    @csrf @method('DELETE')<button class="ac-link" type="submit">Xóa</button>
                </form>
                @unless($address->is_default)
                    <form method="post" action="{{ route('account.addresses.default',$address->id) }}">
                        @csrf @method('PATCH')<button class="ac-secondary" type="submit">Đặt làm mặc định</button>
                    </form>
                @endunless
                @if($cart)<a class="ac-primary" href="{{ route('cart',['address'=>$address->id]) }}">Giao đến đây</a>@endif
            </div>
        </article>
    @empty
        <div class="ac-body">Bạn chưa lưu địa chỉ nào. Thêm địa chỉ đầu tiên để dùng cho lần đặt món tiếp theo.</div>
    @endforelse
</section>
@if($cart)<a class="ac-link" href="{{ route('cart') }}">Quay lại giỏ hàng</a>@endif
<dialog id="address-dialog" aria-labelledby="address-title" data-key="{{ config('services.google_maps.browser_key') }}"
    data-open="{{ old('address_form',request()->boolean('new')?'new':'') }}"
    data-old="{{ json_encode(collect(session()->getOldInput())->only($fields)) }}">
    <form method="post" action="{{ route('account.addresses.store') }}">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <input type="hidden" name="address_form">
        <input type="hidden" name="return_to" value="{{ $cart?'cart':'account' }}">
        <input type="hidden" name="latitude"><input type="hidden" name="longitude">
        <header><h2 id="address-title">Địa chỉ mới</h2><button class="ac-link" type="button" data-close aria-label="Đóng"><x-icon name="close"/></button></header>
        <div class="addr-form">
            @if(old('address_form') && $errors->any())<div role="alert" class="field-error">{{ $errors->first() }}</div>@endif
            <div class="addr-pair">
                <label class="ac-field">Họ và tên<input name="recipient" required maxlength="100" autocomplete="name"></label>
                <label class="ac-field">Số điện thoại<input name="phone" required type="tel" maxlength="32" autocomplete="tel"></label>
            </div>
            <label class="ac-field">Phường / xã, tỉnh / thành phố<input name="area" maxlength="200" placeholder="Nhập khu vực hoặc chọn trên bản đồ"></label>
            <label class="ac-field">Địa chỉ cụ thể<input name="detail" required maxlength="200" placeholder="Số nhà, tên đường, tòa nhà" autocomplete="street-address"></label>
            <div class="addr-map-tools">
                <button class="ac-secondary" type="button" id="map-gps"><x-icon name="pin"/>Vị trí hiện tại</button>
                <button class="ac-link" type="button" id="map-show">Chọn trên bản đồ</button>
            </div>
            <div id="map-panel" hidden>
                <div class="addr-map-tools">
                    <input id="map-query" aria-label="Địa điểm" placeholder="Tìm đường, địa danh">
                    <button class="ac-link" type="button" id="map-search">Tìm</button>
                </div>
                <div id="address-map" aria-label="Bản đồ giao hàng"></div>
                <button class="ac-link" type="button" id="map-center">Ghim ở giữa bản đồ</button>
            </div>
            <small>Khi dùng bản đồ, vị trí hoặc từ khóa được gửi đến {{ config('services.google_maps.browser_key') ? 'Google Maps' : 'OpenStreetMap và Photon' }}.</small>
            <small id="map-state" role="status"></small>
            <div class="addr-map-tools" id="pin-actions" hidden>
                <a class="ac-link" target="_blank" rel="noreferrer">Xem trên Google Maps</a>
                <button type="button" class="ac-link" id="map-clear">Bỏ ghim</button>
            </div>
            <div class="ac-choice" role="group" aria-label="Loại địa chỉ">
                @foreach($labels as $value=>$text)
                    <label><input type="radio" name="label" value="{{ $value }}">{{ $text }}</label>
                @endforeach
            </div>
            <label class="addr-default"><input type="checkbox" name="is_default" value="1">Đặt làm địa chỉ mặc định</label>
        </div>
        <footer><button type="button" class="ac-secondary" data-close>Trở lại</button><button type="submit" class="ac-primary">Hoàn thành</button></footer>
    </form>
</dialog>
@endsection
