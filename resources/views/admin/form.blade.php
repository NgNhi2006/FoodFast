@extends('layouts.admin')
@php($noun=match($section){'products'=>'sản phẩm','categories'=>'nhóm sản phẩm','accounts'=>'tài khoản'})
@section('title',($editing?'Sửa ':'Thêm ').$noun)
@section('content')
<a class="breadcrumb" href="{{ route('admin.index',$section) }}">Quản trị / {{ ucfirst($noun) }}</a><div class="admin-heading"><div><h1>{{ $editing?'Sửa':'Thêm' }} {{ $noun }}</h1><p>{{ $editing?'Cập nhật thông tin và lưu thay đổi.':'Điền thông tin để tạo bản ghi mới.' }}</p></div><a class="button button-outline" href="{{ route('admin.index',$section) }}">Trở về danh sách</a></div>
<form class="admin-form" method="post" enctype="multipart/form-data" action="{{ $editing?route('admin.update',[$section,$record->getKey()]):route('admin.store',$section) }}">@csrf
@if($section==='accounts')<p class="form-note">{{ $editing?'Vai trò hiện tại: '.($record->isAdmin()?'Quản trị viên':'Khách hàng').'. Biểu mẫu này chỉ cập nhật thông tin tài khoản.':'Tài khoản mới có quyền khách hàng.' }}</p>@endif
@if($section==='accounts')<p class="form-note">Mật khẩu mới cần từ 12 đến 128 ký tự. Bỏ kích hoạt sẽ khóa tài khoản và kết thúc các phiên đang đăng nhập. Không thể khóa hoặc xóa admin đang hoạt động cuối cùng.</p>@endif
@if($section==='products')<p class="form-note">Giá được nhập theo nghìn đồng. Mỗi ảnh tối đa 8 MB. Khi sửa, để trống ô ảnh để giữ ảnh hiện tại.</p>@endif
@php($fields=match($section){
'products'=>['masp'=>'Mã sản phẩm','nhom_id'=>'Nhóm sản phẩm','tensp'=>'Tên sản phẩm','mota'=>'Mô tả','dongiacu'=>'Đơn giá cũ (nghìn đồng)','dongiamoi'=>'Đơn giá mới (nghìn đồng)','img1'=>'Ảnh 1','img2'=>'Ảnh 2','img3'=>'Ảnh 3','img4'=>'Ảnh 4','ghichu'=>'Ghi chú','diemnoibat'=>'Điểm nổi bật','dieukienchamsoc'=>'Điều kiện chăm sóc','cachchamsoc'=>'Cách chăm sóc','xuatxu'=>'Xuất xứ','ngaydang'=>'Ngày đăng','kichthuoc'=>'Kích thước','nguoidang'=>'Người đăng','giongloai'=>'Giống loại'],
'categories'=>['id'=>'Mã nhóm','tennhom'=>'Tên nhóm','ghichu'=>'Ghi chú'],
'accounts'=>['tendangnhap'=>'Tên đăng nhập','matkhau'=>$editing?'Mật khẩu mới (để trống để giữ nguyên)':'Mật khẩu','hoten'=>'Họ tên','email'=>'Email']
})
<div class="form-grid">
@foreach($fields as $key=>$label)
@php($isText=in_array($key,['mota','ghichu','diemnoibat','dieukienchamsoc','cachchamsoc']))
<label @class(['field','field-wide'=>$isText]) for="field-{{ $key }}">{{ $label }}
@if($key==='nhom_id')<select id="field-{{ $key }}" name="{{ $key }}" required>@foreach($groups as $group)<option value="{{ $group->id }}" @selected((string)old($key,$record->$key)===(string)$group->id)>{{ $group->tennhom }}</option>@endforeach</select>
@elseif(str_starts_with($key,'img'))<input id="field-{{ $key }}" name="{{ $key }}" type="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" @required(!$editing && $key==='img1' && $media->isEmpty())>@if($record->$key)@include('partials.food-picture',['filename'=>$record->$key,'alt'=>'Ảnh hiện tại: '.$label])@endif
@elseif($isText)<textarea id="field-{{ $key }}" name="{{ $key }}" rows="4">{{ old($key,$record->$key) }}</textarea>
@else<input id="field-{{ $key }}" name="{{ $key }}" type="{{ $key==='matkhau'?'password':($key==='email'?'email':(in_array($key,['dongiacu','dongiamoi','id'])?'number':'text')) }}" value="{{ $key==='matkhau'?'':old($key,$record->$key) }}" @readonly($editing && in_array($key,['masp','id','tendangnhap'])) @required(in_array($key,['masp','id','tennhom','tendangnhap','tensp','dongiacu','dongiamoi']) || (!$editing && $key==='matkhau')) @if(in_array($key,['dongiacu','dongiamoi'])) min="0" max="1000000" @endif @if($key==='id') min="1" @endif>
@endif
@error($key)<span class="field-error">{{ $message }}</span>@enderror
</label>
@endforeach
</div>
@if(in_array($section,['products','accounts']))<label class="checkbox-label"><input type="checkbox" name="enable" value="1" @checked(old('enable',$editing?$record->enable:1))> Kích hoạt</label>@endif
@if($section==='products' && $media->isNotEmpty())<h2>Chọn ảnh từ thư viện theo thứ tự</h2><p>Vị trí 1 là ảnh chính. Ảnh tải lên ở trên được ưu tiên hơn lựa chọn trong thư viện.</p><div class="form-grid">@foreach(['img1','img2','img3','img4'] as $image)<label>Ảnh vị trí {{ $loop->iteration }}<select name="library_{{ $image }}"><option value="">Giữ ảnh hiện tại / dùng ảnh tải lên</option>@foreach($media as $m)<option value="{{ $m->filename }}" @selected(old('library_'.$image)===$m->filename)>{{ $m->alt?:$m->filename }}</option>@endforeach</select></label>@endforeach</div>@endif
@if($section==='products')<input type="hidden" name="product_options" value="1"><div class="form-grid"><label>Giờ bắt đầu bán món<input name="sell_from" type="time" value="{{ old('sell_from',$record->sell_from?substr($record->sell_from,0,5):'') }}"><small>Để trống cả hai giờ nếu bán theo giờ cửa hàng.</small></label><label>Giờ ngừng bán món<input name="sell_until" type="time" value="{{ old('sell_until',$record->sell_until?substr($record->sell_until,0,5):'') }}"></label><label>Đơn vị bán<input name="unit" value="{{ old('unit',$record->unit??'phần') }}" maxlength="30"></label><label>Thứ tự hiển thị<input name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order',$record->sort_order??0) }}"></label></div><label class="checkbox-label"><input name="featured" type="checkbox" value="1" @checked(old('featured',$record->featured??false))>Món nổi bật trên trang chủ</label>@endif
@if($section==='categories')<input type="hidden" name="category_options" value="1"><label class="checkbox-label"><input name="visible" type="checkbox" value="1" @checked(old('visible',$record->visible??true))>Hiển thị danh mục trên thực đơn</label><label>Thứ tự hiển thị<input name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order',$record->sort_order??0) }}"></label>@endif
<div class="form-actions"><a class="button button-outline" href="{{ route('admin.index',$section) }}">Hủy</a><button class="button button-dark" type="submit">{{ $editing?'Lưu thay đổi':'Thêm '. $noun }}<x-icon name="check"/></button></div>
</form>
@endsection
