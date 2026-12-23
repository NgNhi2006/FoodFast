@extends('layouts.store')
@section('title','Liên hệ & chăm sóc khách hàng · Bếp Sớm')
@push('head')
<link rel="stylesheet" href="{{ asset('css/contact.css') }}?v={{ filemtime(public_path('css/contact.css')) }}">
<script defer src="{{ asset('js/contact.js') }}?v={{ filemtime(public_path('js/contact.js')) }}"></script>
@endpush
@section('content')
@php($selectedTopic=old('topic',$contactTopic))
@php($shouldAutoOpen=$errors->any() || request()->filled('order_reference'))
<section class="care-hero-full" aria-labelledby="care-hero-title" style="--care-hero-bg:url('{{ asset('brand/brand-hero.webp') }}')">
    <div class="care-hero-overlay" aria-hidden="true"></div>
    <div class="care-hero-glow" aria-hidden="true"></div>
    <div class="care-hero-inner container">
        <span class="care-eyebrow">
            <span class="care-eyebrow-dot" aria-hidden="true"></span>
            Chăm sóc khách hàng · Bếp Sớm
        </span>
        <h1 id="care-hero-title">
            <span class="care-h1-light">Liên hệ</span>
            <span class="care-h1-accent">Bếp Sớm</span>
        </h1>
        <p class="care-hero-lead">Bếp mở sớm để đón ngày mới,<br>và luôn sẵn sàng lắng nghe mọi điều bạn cần.</p>
        <div class="care-actions">
            <a class="button care-btn-primary" href="https://zalo.me/0862744098" target="_blank" rel="noopener noreferrer">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/><path d="M9.5 9.5h5l-5 5h5"/></svg>
                <span>Chat qua Zalo</span>
                <x-icon name="arrow"/>
            </a>
            <button type="button" class="button care-btn-ghost" data-care-open-modal>
                <span>Gửi yêu cầu hỗ trợ</span>
            </button>
        </div>
        <p class="care-hero-meta">
            Gửi tên món hoặc mã đơn để tiệm kiểm tra nhanh.
            <span aria-hidden="true">·</span>
            <a class="care-meta-link" href="{{ route('orders') }}">Xem đơn hàng của bạn →</a>
        </p>
    </div>
</section>

<div class="care-faq-band container">
    <section class="care-faq" aria-labelledby="care-faq-title">
        <h2 id="care-faq-title">Trước khi gửi lời nhắn</h2>
        <div class="care-faq-list">
            <details><summary>Tôi tìm mã đơn hàng ở đâu? <x-icon name="plus"/></summary><div><p>Đăng nhập bằng tài khoản đã đặt món rồi mở mục Đơn hàng. Mã được hiển thị ở đầu mỗi đơn, bên cạnh danh sách món và tình trạng xử lý.</p><a class="text-link" href="{{ route('orders') }}">Mở đơn hàng của tôi <x-icon name="arrow"/></a></div></details>
            <details><summary>Tôi muốn thay đổi hoặc hủy đơn đã đặt <x-icon name="plus"/></summary><div><p>Với đơn đang chờ xác nhận, bạn có thể mở Đơn hàng để kiểm tra nút Hủy đơn. Nếu cần đổi món, đổi thông tin nhận hàng hoặc đơn đã được xác nhận, hãy trao đổi qua Zalo hoặc gửi yêu cầu có kèm mã đơn.</p><button type="button" class="text-link care-faq-link-btn" data-contact-topic="don-hang">Gửi yêu cầu về đơn hàng <x-icon name="arrow"/></button></div></details>
            <details><summary>Tôi cần hỏi thêm về thành phần của món <x-icon name="plus"/></summary><div><p>Bạn có thể xem mô tả trong chi tiết món trước. Nếu cần thông tin cụ thể hơn hoặc có yêu cầu riêng, hãy nhắn qua Zalo hay chọn chủ đề Tư vấn món &amp; đặt hàng trong biểu mẫu.</p><a class="text-link" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a></div></details>
        </div>
    </section>
</div>

<dialog class="care-modal" id="care-form-dialog" aria-labelledby="care-form-title" @if($shouldAutoOpen) data-care-autoopen @endif>
    <div class="care-modal-head">
        <h2 id="care-form-title">Gửi yêu cầu hỗ trợ</h2>
        <button type="button" class="care-modal-close" data-care-close-modal aria-label="Đóng">×</button>
    </div>
    <form class="care-form" id="contact-form" method="post" action="{{ route('contact.send') }}">
        @csrf
        <label for="care-topic">Bạn cần hỗ trợ về
            <select id="care-topic" name="topic" required>
                @foreach(\App\Support\CustomerCare::TOPICS as $key=>$label)
                    <option value="{{ $key }}" @selected($selectedTopic===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="care-form-row">
            <label for="hoten">Họ và tên
                <input id="hoten" name="hoten" maxlength="200" value="{{ old('hoten') }}" required autocomplete="name">
                @error('hoten')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label for="contact-info">Số điện thoại hoặc Email
                <input id="contact-info" name="contact_info" maxlength="100" value="{{ old('contact_info', old('sdt', old('email'))) }}" placeholder="09xx xxx xxx hoặc email" required autocomplete="email">
                @error('contact_info')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>
        <label for="care-order">Mã đơn hàng <span class="care-optional">(nếu có)</span>
            <input id="care-order" name="order_reference" maxlength="50" value="{{ old('order_reference',$orderReference) }}" placeholder="Mã đơn (nếu có)">
        </label>
        <label for="noidung">Nội dung cần hỗ trợ
            <textarea id="noidung" name="noidung" rows="3" maxlength="2000" required aria-describedby="care-message-help" placeholder="Mô tả ngắn gọn vấn đề của bạn…">{{ old('noidung') }}</textarea>
            @error('noidung')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <div class="care-message-help" id="care-message-help">
            <span data-contact-count aria-hidden="true">0 / 2.000</span>
        </div>
        <button class="button care-btn-primary care-submit" type="submit">Gửi yêu cầu <x-icon name="arrow"/></button>
    </form>
</dialog>
@endsection
