@extends('layouts.admin')
@section('title',$title)
@section('content')
@include('admin.operations.heading',['description'=>'Nhấn vào từng món để điều chỉnh số lượng còn bán, ngưỡng cảnh báo hoặc chuyển chế độ không giới hạn.'])

<form class="ops-filters inv-search-bar" method="get">
    <label>Tìm món
        <input name="q" value="{{ request('q') }}" maxlength="200" type="search" placeholder="Tìm món theo tên…">
    </label>
    <button type="submit" class="button button-dark">Tìm món</button>
    @if(request('q'))<a href="{{ route('admin.index','inventory') }}">Xóa tìm kiếm</a>@endif
</form>

@if($rows->isEmpty())
    @include('admin.operations.empty',['emptyTitle'=>'Không tìm thấy món phù hợp','emptyText'=>'Thử từ khóa khác hoặc xóa bộ lọc tìm kiếm.'])
@else
    <div class="inv-grid" role="list" aria-label="Danh sách số lượng bán">
        @foreach($rows as $p)
            @php($stateClass = $p->stock === null ? 'unlimited' : ($p->stock <= 0 ? 'cancelled' : ($p->stock <= $p->low_stock ? 'pending' : 'completed')))
            @php($stateLabel = $p->stock === null ? 'Không giới hạn' : ($p->stock <= 0 ? 'Hết hàng' : ($p->stock <= $p->low_stock ? 'Sắp hết · còn '.$p->stock : 'Còn '.$p->stock.' '.$p->unit)))
            <button type="button" class="inv-card" role="listitem"
                data-inv-open
                data-action="{{ route('ops.action',['inventory',$p->masp]) }}"
                data-name="{{ $p->tensp }}"
                data-code="{{ $p->masp }}"
                data-unit="{{ $p->unit }}"
                data-stock="{{ $p->stock === null ? '' : $p->stock }}"
                data-low="{{ $p->low_stock }}"
                data-img="{{ asset('upload/'.$p->img1) }}">
                <div class="inv-card-media">
                    @include('partials.food-picture',['filename'=>$p->img1,'alt'=>$p->tensp])
                </div>
                <div class="inv-card-body">
                    <strong class="inv-card-name">{{ $p->tensp }}</strong>
                    <span class="ops-status inv-badge is-{{ $stateClass }}">{{ $stateLabel }}</span>
                </div>
            </button>
        @endforeach
    </div>
@endif

@include('admin.operations.pagination')

<section class="ops-panel inv-history-panel">
    <div class="ops-panel-heading"><h2>30 điều chỉnh gần nhất</h2></div>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Lịch sử số lượng">
        <table class="data-table">
            <thead><tr><th>Thời gian / Người</th><th>Mã món</th><th class="numeric">Thay đổi</th><th class="numeric">Số dư</th><th>Lý do</th></tr></thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td>{{ \App\Support\ShopSettings::time($m->created_at) }}<small>{{ $m->actor }}</small></td>
                        <td>{{ $m->product_id }}</td>
                        <td class="numeric">{{ $m->delta>0?'+':'' }}{{ $m->delta }}</td>
                        <td class="numeric">{{ $m->balance ?? 'Không giới hạn' }}</td>
                        <td>{{ $m->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có điều chỉnh.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.operations.scroll-hint')
</section>

{{-- Single reusable Modal for adjusting stock --}}
<dialog class="ops-od-dialog" id="inv-adjust-dialog" aria-labelledby="inv-dialog-title">
    <form class="ops-form" method="post" action="" data-inv-form>
        @csrf
        <input type="hidden" name="action" value="adjust">
        <input type="hidden" name="version_stock" value="" data-inv-version>
        <div class="ops-od-dialog-head">
            <div class="inv-dialog-product">
                <img src="" alt="" width="44" height="44" data-inv-img>
                <div>
                    <h2 id="inv-dialog-title" data-inv-name>Điều chỉnh số lượng</h2>
                    <small data-inv-current>—</small>
                </div>
            </div>
            <button type="button" class="ops-od-dialog-close" data-od-close aria-label="Đóng">×</button>
        </div>
        <div class="form-grid inv-dialog-fields">
            <label>Cách quản lý
                <select name="mode" data-inv-mode>
                    <option value="adjust">Điều chỉnh số lượng</option>
                    <option value="limited">Giới hạn số lượng</option>
                    <option value="unlimited">Không giới hạn</option>
                </select>
            </label>
            <label>Thêm (+) / giảm (−)
                <input name="delta" type="number" min="-1000000" max="1000000" value="0" required data-inv-delta>
            </label>
            <label>Cảnh báo khi còn ≤
                <input name="low_stock" type="number" min="0" max="1000000" value="5" required data-inv-low>
            </label>
            <label>Lý do điều chỉnh
                <input name="reason" required maxlength="255" placeholder="Nhập ca, bổ sung, hao hụt…" data-inv-reason>
            </label>
        </div>
        <div class="ops-od-form-actions">
            <button class="button button-dark" type="submit">Lưu số lượng</button>
            <button class="button button-outline" type="button" data-od-close>Hủy</button>
        </div>
    </form>
</dialog>
@endsection
