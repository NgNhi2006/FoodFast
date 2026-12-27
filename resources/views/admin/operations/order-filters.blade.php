@include('admin.operations.order-assets')
@php
    $paymentPage = $section === 'payments';
    $key = $paymentPage ? 'payment' : 'status';
    $quick = $paymentPage
        ? [''=>'Cần thu / kiểm tra','refund_due'=>'Cần hoàn','paid'=>'Đã thu','refunded'=>'Đã hoàn']
        : [''=>'Tất cả','pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','preparing'=>'Đang chuẩn bị','ready'=>'Sẵn sàng giao','delivering'=>'Đang giao','delivery_failed'=>'Giao thất bại'];
    $expanded = request()->filled('assigned') || (request('range') && request('range') !== 'all')
        || request()->filled($paymentPage ? 'status' : 'payment') || !isset($quick[request($key) ?? '']);
@endphp
<nav class="desk-quick" aria-label="Lọc nhanh">
    @foreach($quick as $value=>$label)
        <a href="{{ request()->fullUrlWithQuery([$key=>$value,'page'=>null]) }}" @if((request($key) ?? '')===$value) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
<form data-order-list="{{ $section }}" class="desk-search" method="get">
    <input name="q" aria-label="Tìm đơn" value="{{ request('q') }}" type="search" maxlength="200" placeholder="Mã đơn, tên, SĐT, email">
    @if(!$paymentPage && in_array(request('sort'),['oldest','newest'],true))
        <input type="hidden" name="sort" value="{{ request('sort') }}">
    @endif
    @if($paymentPage)
        <select name="method" aria-label="Phương thức thanh toán">
            <option value="">Mọi phương thức</option>
            <option value="prepaid" @selected(request('method')==='prepaid')>Chuyển khoản trước</option>
            <option value="cod" @selected(request('method')==='cod')>COD</option>
        </select>
    @endif
    <button class="button button-dark" type="submit">Lọc đơn</button>
    <a href="{{ route('admin.index',$section) }}">Xóa bộ lọc</a>
    <details @if($expanded && $paymentPage) open @endif>
        <summary>Bộ lọc nâng cao{{ !$paymentPage && $expanded ? ' · Đang áp dụng' : '' }}</summary>
        <div class="ops-filters">
<label>Trạng thái<select name="status"><option value="">Tất cả trạng thái</option>@foreach(\App\Support\OrderOperations::STATUSES as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Thanh toán<select name="payment"><option value="">{{ $section==='payments'?'Cần đối soát':'Tất cả' }}</option>@foreach(\App\Support\OrderOperations::PAYMENTS as $k=>$v)<option value="{{ $k }}" @selected(request('payment')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Phụ trách<select name="assigned"><option value="">Tất cả nhân viên</option>@foreach($staff as $a)<option value="{{ $a->tendangnhap }}" @selected(request('assigned')===$a->tendangnhap)>{{ $a->hoten?:$a->tendangnhap }}</option>@endforeach</select></label>
@include('admin.operations.dates',['defaultRange'=>'all'])
            <button class="button button-dark" type="submit">Áp dụng bộ lọc</button>
        </div>
    </details>
</form>
