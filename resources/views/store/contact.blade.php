@extends('layouts.store')
@section('title','Liên hệ & chăm sóc khách hàng · Bếp Sớm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/contact.css') }}?v={{ filemtime(public_path('css/contact.css')) }}">
<script defer src="{{ asset('js/contact.js') }}?v={{ filemtime(public_path('js/contact.js')) }}"></script>
@endpush
@section('content')
@php
    $selectedTopic=old('topic',$contactTopic);
    $zaloNumber=preg_replace('/\D/','',$shopContent['support_zalo']??config('shop.support_zalo'));
    $zaloDisplay=preg_replace('/^(\d{4})(\d{3})(\d{3})$/','$1 $2 $3',$zaloNumber);
@endphp
<div class="care-page container">
    <header class="care-heading"><a class="breadcrumb" href="{{ route('home') }}">Trang chủ / Liên hệ</a><h1>Liên hệ Bếp Sớm</h1><p>Hỏi về món, trao đổi đơn hàng hoặc chia sẻ trải nghiệm. Chọn cách liên hệ thuận tiện với bạn.</p></header>
    <div class="care-layout">
        <section class="care-support" aria-labelledby="care-support-title">
            <h2 id="care-support-title">Chăm sóc khách hàng</h2><p>Tiệm tiếp nhận câu hỏi trước khi đặt món và hỗ trợ những vấn đề phát sinh với đơn hàng của bạn.</p>
            @if($zaloNumber)
            <div class="care-zalo"><h3>Trao đổi với tiệm qua Zalo</h3><p class="care-zalo-number">{{ $zaloDisplay }}</p><p>Gửi tên món hoặc mã đơn kèm điều bạn cần hỗ trợ để Bếp Sớm dễ kiểm tra.</p><a class="button button-dark" href="https://zalo.me/{{ $zaloNumber }}" target="_blank" rel="noopener noreferrer">Chat Zalo với Bếp Sớm <x-icon name="arrow"/></a></div>
            @endif
            @if(!empty($shopContent['support_email']))<div class="care-email"><x-icon name="mail"/><div><h3>Email chăm sóc khách hàng</h3><a href="mailto:{{ $shopContent['support_email'] }}">{{ $shopContent['support_email'] }}</a></div></div>@endif
            @if(!empty($shopContent['support_hours']))<p class="care-hours">Thời gian hỗ trợ: {{ $shopContent['support_hours'] }}</p>@endif
            <nav class="care-needs" aria-label="Bạn cần hỗ trợ về việc gì?">
                @foreach([
                    'tu-van-mon'=>['title'=>'Tư vấn món & đặt hàng','text'=>'Hỏi về thành phần, chọn món và cách đặt tại Bếp Sớm.'],
                    'don-hang'=>['title'=>'Hỗ trợ đơn hàng','text'=>'Trao đổi về món đã đặt, thông tin nhận hàng hoặc tình trạng đơn.'],
                    'phan-hoi'=>['title'=>'Góp ý & phản ánh','text'=>'Gửi nhận xét về món, cách phục vụ và điều tiệm cần làm tốt hơn.']
                ] as $key=>$need)
                <a href="{{ route('contact',['topic'=>$key]) }}#contact-form" data-contact-topic="{{ $key }}" @if($selectedTopic===$key) aria-current="true" @endif><div><h3>{{ $need['title'] }}</h3><p>{{ $need['text'] }}</p></div><x-icon name="arrow"/></a>
                @endforeach
            </nav>
            <a class="text-link care-orders" href="{{ route('orders') }}">Xem đơn hàng của bạn <x-icon name="arrow"/></a>
        </section>
        <section class="care-form-panel" id="contact-form" aria-labelledby="care-form-title">
            <h2 id="care-form-title">Gửi yêu cầu hỗ trợ</h2><p>Để lại lời nhắn và thông tin liên hệ. Bộ phận chăm sóc khách hàng sẽ tiếp nhận yêu cầu của bạn.</p>
            <form class="care-form" method="post" action="{{ route('contact.send') }}">
                @csrf
                <label for="care-topic">Bạn cần hỗ trợ về<select id="care-topic" name="topic" required>@foreach(\App\Support\CustomerCare::TOPICS as $key=>$label)<option value="{{ $key }}" @selected($selectedTopic===$key)>{{ $label }}</option>@endforeach</select></label>
                <label for="hoten">Họ và tên<input id="hoten" name="hoten" maxlength="200" value="{{ old('hoten') }}" required autocomplete="name"></label>
                <div class="care-form-row"><label for="sdt">Số điện thoại<input id="sdt" name="sdt" type="tel" inputmode="tel" value="{{ old('sdt') }}" pattern="[0-9]{9,10}" maxlength="10" required autocomplete="tel"></label><label for="email">Email<input id="email" name="email" type="email" maxlength="100" value="{{ old('email') }}" required autocomplete="email"></label></div>
                <label for="care-order"><span>Mã đơn hàng <span class="care-optional">(nếu có)</span></span><input id="care-order" name="order_reference" maxlength="50" value="{{ old('order_reference',$orderReference) }}" placeholder="Ví dụ: #123" aria-describedby="care-order-help"><small id="care-order-help">Mã đơn nằm trong mục Đơn hàng của tài khoản đã đặt món.</small></label>
                <label for="noidung">Nội dung cần hỗ trợ<textarea id="noidung" name="noidung" rows="5" maxlength="2000" required aria-describedby="care-message-help">{{ old('noidung') }}</textarea></label><div class="care-message-help" id="care-message-help"><span>Mô tả tên món, vấn đề hoặc yêu cầu của bạn.</span><span data-contact-count aria-hidden="true">0 / 2.000</span></div>
                <button class="button button-dark" type="submit">Gửi yêu cầu cho Bếp Sớm <x-icon name="arrow"/></button>
                <p class="care-form-note">Tiệm sử dụng thông tin bạn cung cấp để liên hệ và xử lý yêu cầu này.</p>
            </form>
        </section>
    </div>
    <section class="care-faq" aria-labelledby="care-faq-title"><div><h2 id="care-faq-title">Trước khi gửi lời nhắn</h2><p>Một vài thông tin giúp bạn tìm đúng nơi cần hỗ trợ.</p></div><div class="care-faq-list">
        <details><summary>Tôi tìm mã đơn hàng ở đâu? <x-icon name="plus"/></summary><div><p>Đăng nhập bằng tài khoản đã đặt món rồi mở mục Đơn hàng. Mã được hiển thị ở đầu mỗi đơn, bên cạnh danh sách món và tình trạng xử lý.</p><a class="text-link" href="{{ route('orders') }}">Mở đơn hàng của tôi <x-icon name="arrow"/></a></div></details>
        <details><summary>Tôi muốn thay đổi hoặc hủy đơn đã đặt <x-icon name="plus"/></summary><div><p>Với đơn đang chờ xác nhận, bạn có thể mở Đơn hàng để kiểm tra nút Hủy đơn. Nếu cần đổi món, đổi thông tin nhận hàng hoặc đơn đã được xác nhận, hãy trao đổi với Bếp Sớm qua Zalo hoặc gửi yêu cầu có kèm mã đơn.</p><a class="text-link" href="{{ route('contact',['topic'=>'don-hang']) }}#contact-form" data-contact-topic="don-hang">Gửi yêu cầu về đơn hàng <x-icon name="arrow"/></a></div></details>
        <details><summary>Tôi cần hỏi thêm về thành phần của món <x-icon name="plus"/></summary><div><p>Bạn có thể xem mô tả trong chi tiết món trước. Nếu cần thông tin cụ thể hơn hoặc có yêu cầu riêng, gửi tên món cho tiệm qua Zalo hay chọn chủ đề Tư vấn món & đặt hàng trong biểu mẫu.</p><a class="text-link" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a></div></details>
    </div></section>
</div>
@endsection
