@extends('auth.account-layout')
@section('title', 'Hồ sơ và bảo mật · Bếp Sớm')

@section('account-content')
<div class="account-edit-heading">
    <h1>Hồ sơ và bảo mật</h1>
    <a class="button button-outline account-action" href="{{ route('account.security') }}"><x-icon name="shield"/> Bảo mật tài khoản</a>
</div>
<section class="account-edit-card" aria-labelledby="profile-form-title">
    <h2 id="profile-form-title">Thông tin nhận hàng</h2>
    <p>Giỏ hàng tự điền thông tin này. Bạn có thể thay đổi người nhận, số điện thoại và địa chỉ cho từng đơn.</p>
    <form class="form-stack account-profile-form" method="post" action="{{ route('account.profile.update') }}">
        @csrf
        <div class="account-profile-fields">
            <div class="field">
                <label for="profile-name">Họ và tên</label>
                <input id="profile-name" name="hoten" value="{{ old('hoten', $account->hoten) }}" autocomplete="name" maxlength="100" required @error('hoten') aria-invalid="true" aria-describedby="profile-name-error" @enderror>
                @error('hoten')<span id="profile-name-error" class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="profile-phone">Số điện thoại</label>
                <input id="profile-phone" name="phone" type="tel" value="{{ old('phone', $account->phone) }}" autocomplete="tel" maxlength="32" @error('phone') aria-invalid="true" aria-describedby="profile-phone-error" @enderror>
                @error('phone')<span id="profile-phone-error" class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="field" id="dia-chi">
            <label for="profile-address">Địa chỉ mặc định</label>
            <textarea id="profile-address" name="default_address" autocomplete="street-address" rows="3" maxlength="200" placeholder="Số nhà, đường, phường/xã, tỉnh/thành" @error('default_address') aria-invalid="true" aria-describedby="profile-address-error" @enderror>{{ old('default_address', $account->default_address) }}</textarea>
            @error('default_address')<span id="profile-address-error" class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="account-profile-actions">
            <a class="button button-outline account-action" href="{{ route('account.profile') }}">Quay lại</a>
            <button class="button button-dark account-action" type="submit">Lưu thông tin</button>
        </div>
    </form>
</section>
@endsection
