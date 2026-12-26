@extends('auth.account-layout')
@section('title', 'Tài khoản của tôi · Bếp Sớm')
@section('account-content')
<section class="ac-panel">
    <header class="ac-heading">
        <div><h1>Hồ sơ của tôi</h1><p>Quản lý thông tin cá nhân và ảnh đại diện.</p></div>
    </header>
    <form class="ac-body ac-profile" action="{{ route('account.profile.update') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="ac-info">
            <div class="ac-row"><span>Tên đăng nhập</span><strong>{{ $account->tendangnhap }}</strong></div>
            <label class="ac-row ac-field"><span>Họ và tên</span>
                <input name="hoten" autocomplete="name" required maxlength="100" value="{{ old('hoten', $account->hoten) }}" @if(request()->routeIs('account.profile.edit')) autofocus @endif>
            </label>
            <div class="ac-row"><span>Email</span><span>{{ $account->email ?: 'Chưa có email' }}</span></div>
            <label class="ac-row ac-field"><span>Số điện thoại</span>
                <input type="tel" name="phone" autocomplete="tel" maxlength="32" value="{{ old('phone', $account->phone) }}">
            </label>
            <div class="ac-row" role="group" aria-labelledby="gender-title">
                <span id="gender-title">Giới tính</span>
                <div class="ac-choice">
                    @foreach(['male'=>'Nam','female'=>'Nữ','other'=>'Khác'] as $key=>$label)
                        <label><input type="radio" name="gender" value="{{ $key }}" @checked(old('gender',$account->gender)===$key)>{{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <label class="ac-row ac-field"><span>Ngày sinh</span>
                <input type="date" name="birth_date" min="1900-01-01" max="{{ now()->toDateString() }}" value="{{ old('birth_date',$account->birth_date) }}">
            </label>
        </div>
        <div class="ac-photo">
            @include('auth.avatar')
            <label class="ac-secondary">Chọn ảnh<input type="file" class="sr-only" name="avatar" accept="image/jpeg,image/png"></label>
            <small role="status">JPEG hoặc PNG, tối đa 1 MB</small>
            @if($account->avatar_path)<label><input type="checkbox" name="remove_avatar" value="1"> Xóa ảnh</label>@endif
        </div>
        <div class="ac-save"><button type="submit" class="ac-primary">Lưu thay đổi</button></div>
    </form>
</section>
<section class="ac-panel ac-body ac-recent">
    <x-icon name="box"/>
    <div>
        <h2>Đơn gần nhất</h2>
        @if($latestOrder)
            <strong>{{ \App\Support\OrderOperations::orderCode($latestOrder) }}</strong>
            · {{ \App\Support\OrderOperations::STATUSES[$latestOrder->status] ?? $latestOrder->status }}
            · {{ number_format($latestOrder->total*1000,0,',','.') }}đ
            <p>{{ $latestItems->sum('soluong') }} phần · {{ \App\Support\OrderOperations::PAYMENTS[$latestOrder->payment_status] ?? $latestOrder->payment_status }}</p>
        @else
            <p>Bạn chưa có đơn hàng nào.</p>
        @endif
    </div>
    @if($latestOrder)
        <a class="ac-link" href="{{ route('orders') }}#don-{{ $latestOrder->id }}">Xem chi tiết <x-icon name="arrow"/></a>
    @else
        <a class="ac-link" href="{{ route('catalog') }}">Xem thực đơn <x-icon name="arrow"/></a>
    @endif
</section>
<script>
const photo = document.querySelector('.ac-photo');
photo.querySelector('[name=avatar]').addEventListener('change', event => {
    const input = event.target, file = input.files[0];
    if (!file) return;
    if (file.size > 1048576 || !['image/jpeg','image/png'].includes(file.type)) {
        input.value = '';
        photo.querySelector('small').textContent = 'Chọn lại ảnh JPEG hoặc PNG tối đa 1 MB.';
        return;
    }
    const image = new Image();
    image.alt = '';
    image.onload = () => URL.revokeObjectURL(image.src);
    image.src = URL.createObjectURL(file);
    photo.querySelector('.ac-avatar').replaceChildren(image);
    photo.querySelector('small').textContent = 'Bấm Lưu thay đổi để cập nhật ảnh.';
    photo.querySelector('[name=remove_avatar]')?.parentElement.remove();
});
</script>
@endsection
