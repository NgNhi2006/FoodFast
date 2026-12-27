@extends('layouts.admin')
@section('title',$title)
@if($section==='audit')
    @push('head')
        <script defer src="{{ asset('js/admin-catalog.js') }}?v={{ filemtime(public_path('js/admin-catalog.js')) }}"></script>
    @endpush
@endif
@section('content')
@php
    $productList = $section === 'products';
    $trash = $productList && request()->boolean('trash');
    $canToggle = $productList && !$trash && \App\Support\OperationsAccess::allows($currentAccount, 'products', 'write');
    $searchLabel = $trash ? 'Tìm trong thùng rác' : ($productList ? 'Tìm theo tên hoặc mã món' : 'Tìm trong danh sách');
@endphp
<div @class(['admin-heading','catalog-heading'=>$productList])>
    <div>
        <h1>{{ $title }}</h1>
        @if($section==='audit')
            <p>Thời gian hiển thị theo giờ Việt Nam (UTC+7).</p>
        @elseif(!$productList)
            <p>Quản lý thông tin {{ mb_strtolower($title) }} của Bếp Sớm.</p>
        @endif
    </div>
    @if(in_array($section,['products','categories','accounts']))
        <a class="button button-dark" href="{{ route('admin.create',$section) }}"><x-icon name="plus"/>Thêm {{ mb_strtolower($title) }}</a>
    @endif
</div>
<div @class(['admin-toolbar','catalog-toolbar'=>$productList,'cat-toolbar'=>$section==='categories'])>
    @if($productList)
        <nav class="catalog-tabs" aria-label="Phạm vi sản phẩm">
            <a href="{{ route('admin.index','products') }}" @unless($trash) aria-current="page" @endunless>Đang quản lý</a>
            <a href="{{ route('admin.index',['products','trash'=>1]) }}" @if($trash) aria-current="page" @endif>Thùng rác</a>
        </nav>
    @endif
    <span><strong data-visible-count>{{ $rows->total() }}</strong> {{ $productList ? 'món' : 'bản ghi' }}</span>
    <form method="get" action="{{ route('admin.index',$section) }}" class="table-search @if($section==='categories') cat-search @endif">
        @if($trash)<input type="hidden" name="trash" value="1">@endif
        @unless($productList)<x-icon name="search"/>@endunless
        <label class="sr-only" for="table-search">{{ $searchLabel }}</label>
        <input id="table-search" name="q" type="search" maxlength="200" value="{{ request('q') }}" placeholder="{{ $productList ? $searchLabel : ($section==='categories'?'Tìm trong toàn bộ danh mục…':'Tìm trong toàn bộ danh sách…') }}">
        <button class="icon-button" type="submit" aria-label="Tìm bản ghi"><x-icon name="search"/></button>
    </form>
    @if(request()->filled('q'))
        <a class="text-link" href="{{ route('admin.index',$trash ? ['products','trash'=>1] : $section) }}">Xóa tìm kiếm</a>
    @endif
</div>
@if($canToggle && $rows->isNotEmpty())
    <form id="product-bulk" method="post" action="{{ route('ops.save','products') }}" class="ops-filters catalog-bulk" data-confirm="Áp dụng thay đổi cho các món đã tích chọn? Đơn cũ được giữ nguyên.">
        @csrf
        <label><span class="sr-only">Với các món đã tích chọn</span>
            <select name="operation" required>
                <option value="hide">Ngừng bán</option>
                <option value="show">Mở bán</option>
                <option value="trash">Thùng rác</option>
            </select>
        </label>
        <button class="button button-outline" type="submit">Áp dụng<span class="catalog-bulk-label"> cho món đã chọn</span></button>
        <span data-bulk-count aria-live="polite">Chưa chọn món</span>
    </form>
@endif
@if($rows->isEmpty())<div class="empty-state"><x-icon name="box"/><h2>{{ request('q')?'Không có bản ghi phù hợp.':'Chưa có dữ liệu.' }}</h2><p>{{ request('q')?'Thử từ khóa khác hoặc xóa tìm kiếm để xem lại danh sách.':'Các bản ghi sẽ xuất hiện tại đây.' }}</p></div>
@else<div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách {{ $title }}"><table @class(['data-table','catalog-table'=>$productList,'audit-table'=>$section==='audit','account-table'=>$section==='accounts'])><thead><tr>
@if($canToggle)<th>Chọn</th>@endif

@switch($section)
@case('products')<th>Sản phẩm</th><th>Mã / Nhóm</th><th>Giá cũ</th><th>Giá bán</th><th>Trạng thái</th>@break
@case('categories')<th>Mã nhóm</th><th>Tên nhóm</th><th>Số lượng sản phẩm</th><th>Ghi chú</th>@break
@case('accounts')<th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Kích hoạt</th>@break
@case('contacts')<th>Họ tên</th><th>Số điện thoại</th><th>Email</th><th>Nội dung</th>@break
@case('orders')<th>Mã đơn</th><th>Khách hàng</th><th>Địa chỉ</th><th>Điện thoại / Email</th><th>Tổng đơn</th><th>Thanh toán</th>@break
@case('items')<th>Mã / Đơn hàng</th><th>Món đã đặt</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th>@break
@case('audit')<th>Giờ Việt Nam</th><th>Tài khoản thực hiện</th><th>Hành động</th><th>Nhóm / Bản ghi</th><th>Chi tiết</th>@break
@endswitch
@unless($section==='audit')<th class="actions-head">Thao tác</th>@endunless</tr></thead><tbody>
@foreach($rows as $row)
@php($id=match($section){'products'=>$row->masp,'accounts'=>$row->tendangnhap,'contacts'=>$row->sdt,default=>$row->id})
<tr data-table-row @if($section==='categories') class="cat-clickable-row" data-od-open="cat-products-{{ $row->id }}" tabindex="0" @endif>
@if($canToggle)
    <td class="catalog-select"><label><input class="ops-checkbox" type="checkbox" name="ids[]" value="{{ $id }}" form="product-bulk" aria-label="Chọn {{ $row->tensp }}" data-bulk-name="{{ $row->tensp }}"></label></td>
@endif

@switch($section)
@case('products')
    <td class="catalog-name"><div class="table-product">@include('partials.food-picture',['filename'=>$row->img1,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td>
    <td class="catalog-group">{{ $row->masp }}<small>{{ $categories->firstWhere('id',$row->nhom_id)?->tennhom ?? $row->nhom_id }}</small></td>
    <td @class(['numeric','catalog-old-price','same-price'=>$row->dongiacu==$row->dongiamoi])><span class="catalog-phone-label">Giá cũ </span>{{ number_format($row->dongiacu*1000,0,',','.') }}đ</td>
    <td class="numeric catalog-price"><strong>{{ number_format($row->dongiamoi*1000,0,',','.') }}đ</strong></td>
    <td class="catalog-status">
        <span @class(['status','enabled'=>!$trash && $row->enable])>{{ $trash ? 'Trong thùng rác' : ($row->enable ? 'Đang mở bán' : 'Ngừng bán') }}</span>
        @if(!$trash && $row->stock !== null && $row->stock <= 0)<small>Hết số lượng</small>@endif
    </td>
@break
@case('categories')@php($catItems = ($categoryProducts ?? collect())->get($row->id, collect()))<td>{{ $row->id }}</td><td><strong>{{ $row->tennhom }}</strong></td><td><span class="cat-count-badge">{{ $catItems->count() }} món</span></td><td class="cell-copy">{{ $row->ghichu }}</td>@break
@case('accounts')<td><strong>{{ $row->tendangnhap }}</strong></td><td>{{ $row->hoten }}</td><td>{{ $row->email }}</td><td>{{ $row->role==='admin'?'Quản trị viên':'Khách hàng' }}</td><td><span @class(['status','enabled'=>$row->enable])>{{ $row->enable?'Có':'Không' }}</span></td>@break
@case('contacts')<td>{{ $row->hoten }}</td><td>{{ $row->sdt }}</td><td>{{ $row->email }}</td><td class="cell-copy">{{ $row->noidung }}</td>@break
@case('orders')<td><strong>#{{ $row->id }}</strong></td><td>{{ $row->name }}</td><td class="cell-copy">{{ $row->address }}</td><td>{{ $row->tel }}<small>{{ $row->email }}</small></td><td class="numeric"><strong>{{ number_format($row->total*1000,0,',','.') }}đ</strong></td><td>{{ $row->pttt==0?'Khi nhận hàng':$row->pttt }}</td>@break
@case('items')<td>#{{ $row->id }}<small>Đơn #{{ $row->idbill }}</small></td><td><div class="table-product">@include('partials.food-picture',['filename'=>$row->img,'alt'=>''])<strong>{{ $row->tensp }}</strong></div></td><td class="numeric">{{ number_format($row->dongia*1000,0,',','.') }}đ</td><td>{{ $row->soluong }}</td><td class="numeric">{{ number_format($row->thanhtien,0,',','.') }}đ</td>@break
@case('audit')
    @php($change=json_decode($row->changes??'{}',true))
    <td class="audit-time">{{ \App\Support\ShopSettings::time($row->created_at,'d/m/Y H:i:s') }}</td>
    <td class="audit-actor">{{ $row->actor ?? 'Hệ thống / khách chưa đăng nhập' }}</td>
    <td class="audit-action">{{ __('security.actions.'.$row->action) }}</td>
    <td class="audit-record">{{ __('security.sections.'.$row->section) }}<small>{{ $row->record_id }}</small></td>
    <td class="cell-copy audit-detail">
        <details open>
            <summary>Chi tiết<span class="sr-only"> {{ __('security.actions.'.$row->action) }} {{ $row->record_id }}</span></summary>
            <span class="audit-actor">Thực hiện bởi {{ $row->actor ?? 'Hệ thống / khách chưa đăng nhập' }}</span>
            @if(array_key_exists('enabled',$change)){{ $change['enabled']?'Tài khoản được kích hoạt.':'Tài khoản bị khóa.' }} @endif
            @if($change['password_changed']??false) Đã cập nhật mật khẩu. @endif
            @if(!empty($change['fields']))<small>Trường cập nhật: {{ implode(', ',array_map(fn($field)=>__('validation.attributes.'.$field),$change['fields'])) }}</small>@endif
        </details>
    </td>
@break
@endswitch
@unless($section==='audit')<td @class(['catalog-actions'=>$productList])><div class="row-actions">@if($section==='categories')<button type="button" class="table-action" data-od-open="cat-products-{{ $id }}">Xem sản phẩm</button>@endif @if(in_array($section,['products','categories','accounts']))<a class="table-action" href="{{ route('admin.edit',[$section,$id]) }}">Sửa</a>@endif
@if($productList)
    @if($canToggle)
        <form class="catalog-toggle" method="post" action="{{ route('ops.save','products') }}"
              data-confirm="{{ $row->enable ? 'Ngừng bán' : 'Mở bán' }} món “{{ $row->tensp }}”? {{ $row->enable ? 'Món sẽ bị ẩn khỏi thực đơn.' : 'Món vẫn tuân theo giờ bán, số lượng và danh mục.' }} Đơn cũ được giữ nguyên.">
            @csrf
            <input type="hidden" name="ids[]" value="{{ $id }}">
            <input type="hidden" name="operation" value="{{ $row->enable ? 'hide' : 'show' }}">
            <button class="table-action" type="submit">{{ $row->enable ? 'Ngừng bán' : 'Mở bán' }}</button>
        </form>
    @endif
    <details class="catalog-more">
        <summary>Thao tác khác<span class="sr-only"> với {{ $row->tensp }}</span></summary>
        <form method="post" action="{{ route('ops.action',['products',$id]) }}">
            @csrf
            <input type="hidden" name="action" value="duplicate">
            <button class="table-action" type="submit">Nhân bản</button>
        </form>
        <form method="post" action="{{ route('admin.delete',[$section,$id]) }}" data-confirm="{{ $trash?'Khôi phục':'Đưa vào thùng rác' }} món {{ $row->tensp }}? Lịch sử đơn vẫn được giữ.">
            @csrf
            <input type="hidden" name="restore" value="{{ $trash?1:0 }}">
            <button class="table-action {{ $trash?'':'danger' }}" type="submit">{{ $trash?'Khôi phục':'Thùng rác' }}</button>
        </form>
    </details>
@elseif($section==='categories')<button type="button" class="table-action danger" data-od-open="cat-delete-{{ $id }}">Xóa</button>@else<form method="post" action="{{ route('admin.delete',[$section,$id]) }}" data-confirm="Xóa {{ $id }}?">@csrf<button class="table-action danger" type="submit">Xóa</button></form>@endif</div></td>@endunless
</tr>@endforeach
</tbody></table></div>@unless($productList || $section==='audit')<p class="table-hint">Trên màn hình nhỏ, vuốt ngang bảng để xem đủ cột và thao tác.</p>@endunless @endif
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
