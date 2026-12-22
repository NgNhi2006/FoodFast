@extends('layouts.admin')
@section('title',$title)
@section('content')
<div class="admin-heading"><div><h1>{{ $title }}</h1><p>Quản lý thông tin {{ mb_strtolower($title) }} của Bếp Ấm.</p></div>@if(in_array($section,['products','categories','accounts']))<a class="button button-dark" href="{{ route('admin.create',$section) }}"><x-icon name="plus"/>Thêm {{ mb_strtolower($title) }}</a>@endif</div>
<div class="admin-toolbar"><span><strong data-visible-count>{{ $rows->total() }}</strong> bản ghi</span><form method="get" action="{{ route('admin.index',$section) }}" class="table-search"><x-icon name="search"/><label class="sr-only" for="table-search">Tìm trong danh sách</label><input id="table-search" name="q" type="search" maxlength="200" value="{{ request('q') }}" placeholder="Tìm trong toàn bộ danh sách…"><button class="icon-button" type="submit" aria-label="Tìm bản ghi"><x-icon name="search"/></button></form>@if(request('q'))<a class="text-link" href="{{ route('admin.index',$section) }}">Xóa tìm kiếm</a>@endif</div>
@if($rows->isEmpty())<div class="empty-state"><x-icon name="box"/><h2>{{ request('q')?'Không có bản ghi phù hợp.':'Chưa có dữ liệu.' }}</h2><p>{{ request('q')?'Thử từ khóa khác hoặc xóa tìm kiếm để xem lại danh sách.':'Các bản ghi sẽ xuất hiện tại đây.' }}</p></div>
@else<div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách {{ $title }}"><table @class(['data-table','audit-table'=>$section==='audit','account-table'=>$section==='accounts'])><thead><tr>
@switch($section)
@case('products')<th>Sản phẩm</th><th>Mã / Nhóm</th><th>Giá cũ</th><th>Giá mới</th><th>Kích hoạt</th>@break
@case('categories')<th>Mã nhóm</th><th>Tên nhóm</th><th>Ghi chú</th>@break
@case('accounts')<th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Kích hoạt</th>@break
@case('contacts')<th>Họ tên</th><th>Số điện thoại</th><th>Email</th><th>Nội dung</th>@break
@case('orders')<th>Mã đơn</th><th>Khách hàng</th><th>Địa chỉ</th><th>Điện thoại / Email</th><th>Tổng đơn</th><th>Thanh toán</th>@break
@case('items')<th>Mã / Đơn hàng</th><th>Món đã đặt</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th>@break
@case('audit')<th>Thời điểm</th><th>Tài khoản thực hiện</th><th>Hành động</th><th>Nhóm / Bản ghi</th><th>Chi tiết</th>@break
@endswitch
@unless($section==='audit')<th class="actions-head">Thao tác</th>@endunless</tr></thead><tbody>
@foreach($rows as $row)
@php($id=match($section){'products'=>$row->masp,'accounts'=>$row->tendangnhap,'contacts'=>$row->sdt,default=>$row->id})
<tr data-table-row>
@switch($section)
@case('products')<td><div class="table-product">@include('partials.food-picture',['filename'=>$row->img1,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td><td>{{ $row->masp }}<small>{{ $categories->firstWhere('id',$row->nhom_id)?->tennhom ?? $row->nhom_id }}</small></td><td class="numeric">{{ number_format($row->dongiacu*1000,0,',','.') }}đ</td><td class="numeric"><strong>{{ number_format($row->dongiamoi*1000,0,',','.') }}đ</strong></td><td><span @class(['status','enabled'=>$row->enable])>{{ $row->enable?'Có':'Không' }}</span></td>@break
@case('categories')<td>{{ $row->id }}</td><td><strong>{{ $row->tennhom }}</strong></td><td class="cell-copy">{{ $row->ghichu }}</td>@break
@case('accounts')<td><strong>{{ $row->tendangnhap }}</strong></td><td>{{ $row->hoten }}</td><td>{{ $row->email }}</td><td>{{ $row->role==='admin'?'Quản trị viên':'Khách hàng' }}</td><td><span @class(['status','enabled'=>$row->enable])>{{ $row->enable?'Có':'Không' }}</span></td>@break
@case('contacts')<td>{{ $row->hoten }}</td><td>{{ $row->sdt }}</td><td>{{ $row->email }}</td><td class="cell-copy">{{ $row->noidung }}</td>@break
@case('orders')<td><strong>#{{ $row->id }}</strong></td><td>{{ $row->name }}</td><td class="cell-copy">{{ $row->address }}</td><td>{{ $row->tel }}<small>{{ $row->email }}</small></td><td class="numeric"><strong>{{ number_format($row->total*1000,0,',','.') }}đ</strong></td><td>{{ $row->pttt==0?'Khi nhận hàng':$row->pttt }}</td>@break
@case('items')<td>#{{ $row->id }}<small>Đơn #{{ $row->idbill }}</small></td><td><div class="table-product">@include('partials.food-picture',['filename'=>$row->img,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td><td class="numeric">{{ number_format($row->dongia*1000,0,',','.') }}đ</td><td>{{ $row->soluong }}</td><td class="numeric">{{ number_format($row->thanhtien,0,',','.') }}đ</td>@break
@case('audit')<td>{{ $row->created_at }}</td><td>{{ $row->actor ?? 'Hệ thống / khách chưa đăng nhập' }}</td><td>{{ __('security.actions.'.$row->action) }}</td><td>{{ __('security.sections.'.$row->section) }}<small>{{ $row->record_id }}</small></td><td class="cell-copy">@php($change=json_decode($row->changes??'{}',true)) @if(array_key_exists('enabled',$change)){{ $change['enabled']?'Tài khoản được kích hoạt.':'Tài khoản bị khóa.' }} @endif @if($change['password_changed']??false) Đã cập nhật mật khẩu. @endif @if(!empty($change['fields']))<small>Trường cập nhật: {{ implode(', ',array_map(fn($field)=>__('validation.attributes.'.$field),$change['fields'])) }}</small>@endif</td>@break
@endswitch
@unless($section==='audit')<td><div class="row-actions">@if(in_array($section,['products','categories','accounts']))<a class="table-action" href="{{ route('admin.edit',[$section,$id]) }}">Sửa</a>@endif<form method="post" action="{{ route('admin.delete',[$section,$id]) }}" data-confirm="Xóa bản ghi {{ $id }}?">@csrf<button class="table-action danger" type="submit">Xóa</button></form></div></td>@endunless
</tr>@endforeach
</tbody></table></div><p class="table-hint">Trên màn hình nhỏ, vuốt ngang bảng để xem đủ cột và thao tác.</p>@endif
@if($rows->hasPages())<nav class="pagination" aria-label="Phân trang">@if(!$rows->onFirstPage())<a href="{{ $rows->previousPageUrl() }}">Trang trước</a>@endif<span>Trang {{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>@if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">Trang sau</a>@endif</nav>@endif
@endsection
