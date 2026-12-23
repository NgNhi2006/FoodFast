@extends('layouts.admin')
@section('title',$title)
@section('content')
<div class="admin-heading"><div><h1>{{ $title }}</h1><p>Quản lý thông tin {{ mb_strtolower($title) }} của Bếp Sớm.</p></div>@if(in_array($section,['products','categories','accounts']))<a class="button button-dark" href="{{ route('admin.create',$section) }}"><x-icon name="plus"/>Thêm {{ mb_strtolower($title) }}</a>@endif</div>
@if($section==='products')<div class="ops-actions" style="margin-bottom:20px"><a class="button button-outline" href="{{ route('admin.index','products') }}">Đang quản lý</a><a class="button button-outline" href="{{ route('admin.index',['products','trash'=>1]) }}">Thùng rác</a></div>@endif
<div class="admin-toolbar @if($section==='categories') cat-toolbar @endif"><span><strong data-visible-count>{{ $rows->total() }}</strong> bản ghi</span><form method="get" action="{{ route('admin.index',$section) }}" class="table-search @if($section==='categories') cat-search @endif"><x-icon name="search"/><label class="sr-only" for="table-search">Tìm trong danh sách</label><input id="table-search" name="q" type="search" maxlength="200" value="{{ request('q') }}" placeholder="{{ $section==='categories'?'Tìm trong toàn bộ danh mục…':'Tìm trong toàn bộ danh sách…' }}"><button class="icon-button" type="submit" aria-label="Tìm bản ghi"><x-icon name="search"/></button></form>@if(request('q'))<a class="text-link" href="{{ route('admin.index',$section) }}">Xóa tìm kiếm</a>@endif</div>
@if($section==='products' && $rows->isNotEmpty() && !request('trash'))<form id="product-bulk" method="post" action="{{ route('ops.save','products') }}" class="ops-filters" data-confirm="Áp dụng thay đổi cho các món đã tích chọn? Đơn cũ được giữ nguyên.">@csrf<label>Với các món đã tích chọn<select name="operation" required><option value="hide">Ngừng bán / ẩn</option><option value="show">Mở bán</option><option value="trash">Đưa vào thùng rác</option></select></label><button class="button button-outline" type="submit">Áp dụng cho món đã chọn</button><span data-bulk-count>Chưa chọn món</span></form>@endif
@if($rows->isEmpty())<div class="empty-state"><x-icon name="box"/><h2>{{ request('q')?'Không có bản ghi phù hợp.':'Chưa có dữ liệu.' }}</h2><p>{{ request('q')?'Thử từ khóa khác hoặc xóa tìm kiếm để xem lại danh sách.':'Các bản ghi sẽ xuất hiện tại đây.' }}</p></div>
@else<div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách {{ $title }}"><table @class(['data-table','audit-table'=>$section==='audit','account-table'=>$section==='accounts'])><thead><tr>
@if($section==='products')<th>Chọn</th>@endif

@switch($section)
@case('products')<th>Sản phẩm</th><th>Mã / Nhóm</th><th>Giá cũ</th><th>Giá mới</th><th>Kích hoạt</th>@break
@case('categories')<th>Mã nhóm</th><th>Tên nhóm</th><th>Số lượng sản phẩm</th><th>Ghi chú</th>@break
@case('accounts')<th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Kích hoạt</th>@break
@case('contacts')<th>Họ tên</th><th>Số điện thoại</th><th>Email</th><th>Nội dung</th>@break
@case('orders')<th>Mã đơn</th><th>Khách hàng</th><th>Địa chỉ</th><th>Điện thoại / Email</th><th>Tổng đơn</th><th>Thanh toán</th>@break
@case('items')<th>Mã / Đơn hàng</th><th>Món đã đặt</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th>@break
@case('audit')<th>Thời điểm</th><th>Tài khoản thực hiện</th><th>Hành động</th><th>Nhóm / Bản ghi</th><th>Chi tiết</th>@break
@endswitch
@unless($section==='audit')<th class="actions-head">Thao tác</th>@endunless</tr></thead><tbody>
@foreach($rows as $row)
@php($id=match($section){'products'=>$row->masp,'accounts'=>$row->tendangnhap,'contacts'=>$row->sdt,default=>$row->id})
<tr data-table-row @if($section==='categories') class="cat-clickable-row" data-od-open="cat-products-{{ $row->id }}" tabindex="0" @endif>
@if($section==='products')<td><input class="ops-checkbox" type="checkbox" name="ids[]" value="{{ $id }}" form="product-bulk" aria-label="Chọn {{ $row->tensp }}" data-bulk-name="{{ $row->tensp }}" @disabled(request('trash'))></td>@endif

@switch($section)
@case('products')<td><div class="table-product">@include('partials.food-picture',['filename'=>$row->img1,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td><td>{{ $row->masp }}<small>{{ $categories->firstWhere('id',$row->nhom_id)?->tennhom ?? $row->nhom_id }}</small></td><td class="numeric">{{ number_format($row->dongiacu*1000,0,',','.') }}đ</td><td class="numeric"><strong>{{ number_format($row->dongiamoi*1000,0,',','.') }}đ</strong></td><td><span @class(['status','enabled'=>$row->enable])>{{ $row->enable?'Có':'Không' }}</span></td>@break
@case('categories')@php($catItems = ($categoryProducts ?? collect())->get($row->id, collect()))<td>{{ $row->id }}</td><td><strong>{{ $row->tennhom }}</strong></td><td><span class="cat-count-badge">{{ $catItems->count() }} món</span></td><td class="cell-copy">{{ $row->ghichu }}</td>@break
@case('accounts')<td><strong>{{ $row->tendangnhap }}</strong></td><td>{{ $row->hoten }}</td><td>{{ $row->email }}</td><td>{{ $row->role==='admin'?'Quản trị viên':'Khách hàng' }}</td><td><span @class(['status','enabled'=>$row->enable])>{{ $row->enable?'Có':'Không' }}</span></td>@break
@case('contacts')<td>{{ $row->hoten }}</td><td>{{ $row->sdt }}</td><td>{{ $row->email }}</td><td class="cell-copy">{{ $row->noidung }}</td>@break
@case('orders')<td><strong>#{{ $row->id }}</strong></td><td>{{ $row->name }}</td><td class="cell-copy">{{ $row->address }}</td><td>{{ $row->tel }}<small>{{ $row->email }}</small></td><td class="numeric"><strong>{{ number_format($row->total*1000,0,',','.') }}đ</strong></td><td>{{ $row->pttt==0?'Khi nhận hàng':$row->pttt }}</td>@break
@case('items')<td>#{{ $row->id }}<small>Đơn #{{ $row->idbill }}</small></td><td><div class="table-product">@include('partials.food-picture',['filename'=>$row->img,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td><td class="numeric">{{ number_format($row->dongia*1000,0,',','.') }}đ</td><td>{{ $row->soluong }}</td><td class="numeric">{{ number_format($row->thanhtien,0,',','.') }}đ</td>@break
@case('audit')<td>{{ $row->created_at }}</td><td>{{ $row->actor ?? 'Hệ thống / khách chưa đăng nhập' }}</td><td>{{ __('security.actions.'.$row->action) }}</td><td>{{ __('security.sections.'.$row->section) }}<small>{{ $row->record_id }}</small></td><td class="cell-copy">@php($change=json_decode($row->changes??'{}',true)) @if(array_key_exists('enabled',$change)){{ $change['enabled']?'Tài khoản được kích hoạt.':'Tài khoản bị khóa.' }} @endif @if($change['password_changed']??false) Đã cập nhật mật khẩu. @endif @if(!empty($change['fields']))<small>Trường cập nhật: {{ implode(', ',array_map(fn($field)=>__('validation.attributes.'.$field),$change['fields'])) }}</small>@endif</td>@break
@endswitch
@unless($section==='audit')<td><div class="row-actions">@if($section==='categories')<button type="button" class="table-action" data-od-open="cat-products-{{ $id }}">Xem sản phẩm</button>@endif @if(in_array($section,['products','categories','accounts']))<a class="table-action" href="{{ route('admin.edit',[$section,$id]) }}">Sửa</a>@endif
@if($section==='products')<form method="post" action="{{ route('ops.action',['products',$id]) }}">@csrf<input type="hidden" name="action" value="duplicate"><button class="table-action" type="submit">Nhân bản</button></form><form method="post" action="{{ route('admin.delete',[$section,$id]) }}" data-confirm="{{ request('trash')?'Khôi phục':'Đưa vào thùng rác' }} món {{ $row->tensp }}? Lịch sử đơn vẫn được giữ.">@csrf<input type="hidden" name="restore" value="{{ request('trash')?1:0 }}"><button class="table-action {{ request('trash')?'':'danger' }}" type="submit">{{ request('trash')?'Khôi phục':'Thùng rác' }}</button></form>@elseif($section==='categories')<button type="button" class="table-action danger" data-od-open="cat-delete-{{ $id }}">Xóa</button>@else<form method="post" action="{{ route('admin.delete',[$section,$id]) }}" data-confirm="Xóa {{ $id }}?">@csrf<button class="table-action danger" type="submit">Xóa</button></form>@endif</div></td>@endunless
</tr>@endforeach
</tbody></table></div><p class="table-hint">Trên màn hình nhỏ, vuốt ngang bảng để xem đủ cột và thao tác.</p>@endif
@if($rows->hasPages())<nav class="pagination" aria-label="Phân trang">@if(!$rows->onFirstPage())<a href="{{ $rows->previousPageUrl() }}">Trang trước</a>@endif<span>Trang {{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>@if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">Trang sau</a>@endif</nav>@endif

@if($section==='categories')
    @foreach($rows as $row)
        @php($catItems = ($categoryProducts ?? collect())->get($row->id, collect()))
        {{-- Modal: Xem sản phẩm thuộc danh mục --}}
        <dialog class="ops-od-dialog ops-od-dialog-wide" id="cat-products-{{ $row->id }}" aria-labelledby="cat-products-title-{{ $row->id }}">
            <div class="ops-od-dialog-head">
                <h2 id="cat-products-title-{{ $row->id }}">{{ $row->tennhom }} <span class="ops-od-count">{{ $catItems->count() }} món</span></h2>
                <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
            </div>
            @if($catItems->isEmpty())
                <p class="ops-od-muted" style="padding:20px 0">Chưa có sản phẩm nào trong danh mục này.</p>
            @else
                <div class="cat-product-list ops-od-dialog-scroll">
                    @foreach($catItems as $p)
                        @php($isOut = !$p->enable || ($p->stock !== null && $p->stock <= 0))
                        @php($isLow = $p->enable && $p->stock !== null && $p->stock > 0 && $p->stock <= $p->low_stock)
                        <div class="cat-product-row">
                            <div class="cat-product-thumb">@include('partials.food-picture',['filename'=>$p->img1,'alt'=>$p->tensp])</div>
                            <div class="cat-product-info">
                                <strong>{{ $p->tensp }}</strong>
                                <small>{{ number_format($p->dongiamoi*1000,0,',','.') }}đ · Mã: {{ $p->masp }}</small>
                            </div>
                            <span class="ops-status state-{{ $isOut ? 'cancelled' : ($isLow ? 'pending' : 'completed') }}">
                                @if(!$p->enable) Ngừng bán
                                @elseif($p->stock !== null && $p->stock <= 0) Hết hàng
                                @elseif($p->stock !== null) Còn {{ $p->stock }} {{ $p->unit }}
                                @else Còn hàng
                                @endif
                            </span>
                            <a class="table-action" href="{{ route('admin.edit',['products',$p->masp]) }}">Sửa</a>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="ops-od-form-actions" style="margin-top:14px">
                <a class="button button-outline" href="{{ route('admin.edit',['categories',$row->id]) }}">Sửa danh mục</a>
                <button type="button" class="button button-dark" data-od-close>Đóng</button>
            </div>
        </dialog>

        {{-- Modal: Xác nhận xóa danh mục --}}
        <dialog class="ops-od-dialog" id="cat-delete-{{ $row->id }}" aria-labelledby="cat-delete-title-{{ $row->id }}">
            <form class="ops-form" method="post" action="{{ route('admin.delete',['categories',$row->id]) }}">
                @csrf
                <div class="ops-od-dialog-head">
                    <h2 id="cat-delete-title-{{ $row->id }}">Xóa danh mục "{{ $row->tennhom }}"</h2>
                    <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
                </div>
                @if($catItems->isNotEmpty())
                    <p class="ops-od-muted">Danh mục đang có <strong>{{ $catItems->count() }} món</strong>. Vui lòng chọn danh mục nhận các món này trước khi xóa.</p>
                    <label for="move-{{ $row->id }}">Chuyển món sang danh mục
                        <select id="move-{{ $row->id }}" name="move_to" required>
                            <option value="">— Chọn danh mục nhận món —</option>
                            @foreach($categories->where('id','!=',$row->id) as $category)
                                <option value="{{ $category->id }}">{{ $category->tennhom }}</option>
                            @endforeach
                        </select>
                    </label>
                @else
                    <p class="ops-od-muted">Danh mục hiện không có sản phẩm nào. Bạn có chắc muốn xóa?</p>
                @endif
                <div class="ops-od-form-actions">
                    <button type="submit" class="button button-outline danger">Xác nhận xóa</button>
                    <button type="button" class="button button-outline" data-od-close>Hủy</button>
                </div>
            </form>
        </dialog>
    @endforeach
@endif
@endsection
