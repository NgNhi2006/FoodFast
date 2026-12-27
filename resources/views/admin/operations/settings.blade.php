@extends('layouts.admin')
@section('title',$title)
@section('content')@include('admin.operations.heading',['description'=>'Quy tắc nhận đơn áp dụng ở cả website khách và backend. Thời gian theo giờ Việt Nam; giá nhập theo nghìn đồng.'])<form class="ops-form ops-panel ops-form-padded" method="post" action="{{ route('ops.save','settings') }}">@csrf<label class="checkbox-label"><input name="paused" value="1" type="checkbox" @checked(old('paused',$settings['paused']??false))>Tạm dừng nhận đơn mới</label><div class="form-grid"><label>Giờ bắt đầu nhận đơn<input name="opens" type="time" value="{{ old('opens',$settings['opens']??'') }}"><small>Để trống cả hai giờ để không giới hạn theo giờ.</small></label><label>Giờ ngừng nhận đơn<input name="closes" type="time" value="{{ old('closes',$settings['closes']??'') }}"></label><label>Đơn tối thiểu (nghìn đồng)<input name="minimum" type="number" min="0" max="1000000" value="{{ old('minimum',$settings['minimum']??0) }}" required></label><label>Phí giao cố định (nghìn đồng)<input name="delivery_fee" type="number" min="0" max="1000000" value="{{ old('delivery_fee',$settings['delivery_fee']??0) }}" required></label><label>Chuẩn bị dự kiến (phút)<input name="preparation_minutes" type="number" min="1" max="240" value="{{ old('preparation_minutes',$settings['preparation_minutes']??20) }}" required></label><label>Ngày nghỉ<textarea name="holidays" rows="2" maxlength="1000" placeholder="2026-12-25, 2027-01-01">{{ old('holidays',$settings['holidays']??'') }}</textarea></label><label class="field-wide">Khu vực phục vụ (thông tin cho khách)<textarea name="service_area" rows="2" maxlength="1000">{{ old('service_area',$settings['service_area']??'') }}</textarea><small>Chưa có bản đồ kiểm tra địa chỉ tự động. Nhân viên đối chiếu trước khi xác nhận đơn.</small></label></div><button class="button button-dark" type="submit">Lưu quy tắc nhận đơn</button></form>
@php($transfer = config('services.transfer'))
<div class="ops-note">
    <strong>Thanh toán khi nhận hàng (COD) hoặc chuyển khoản trước</strong>
    <p>Chỉ ghi nhận đã thu khi kiểm tra được tiền mặt hoặc tiền vào tài khoản. Cửa hàng đối chiếu chuyển khoản thủ công.</p>
    @if(!empty($transfer['bank']) && !empty($transfer['number']) && !empty($transfer['holder']))
        <p>Đã cấu hình thông tin nhận chuyển khoản cho khách.</p>
    @else
        <p>Chưa đủ thông tin tài khoản nhận tiền. Khách chọn chuyển khoản sẽ được hướng dẫn liên hệ cửa hàng.</p>
    @endif
</div>
@endsection
