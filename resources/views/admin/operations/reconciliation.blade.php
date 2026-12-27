@php
    $money = fn ($amount) => number_format($amount, 0, ',', '.').'đ';
    $reviews = [
        'credits' => 'Đã thu',
        'refunds' => 'Đã hoàn',
        'outstanding' => 'Đã giao còn thu',
        'to_refund' => 'Cần hoàn',
        'duplicates' => 'Mã nghi trùng',
    ];
    $review = request()->query('review');
    $review = is_string($review) && isset($reviews[$review]) ? $review : null;
    $reviewUrl = fn ($group) => route('admin.index', ['reports','type'=>'receipts','review'=>$group] + $rangeParams).'#review';
    $credit = $reconciliation['credits']->sum(fn ($row) => (int) $row[3]);
    $refunded = $reconciliation['refunds']->sum(fn ($row) => (int) $row[3]);
@endphp
<section class="ops-panel reconcile-overview" data-reconciliation id="close-out" aria-labelledby="close-title">
    <div class="ops-panel-heading">
        <div>
            <h2 id="close-title">Đối chiếu cuối ca</h2>
            <p>{{ $period }} · Chỉ xem, chưa khóa sổ</p>
        </div>
        <small>Số liệu lúc <time datetime="{{ $asOf->toIso8601String() }}">{{ $asOf->format('H:i:s d/m/Y') }}</time> · giờ Việt Nam</small>
    </div>
    <div class="reconcile-values">
        @foreach(['credits'=>$credit,'refunds'=>abs($refunded)] as $group=>$value)
            <a href="{{ $reviewUrl($group) }}" data-review="{{ $group }}" @if($review === $group) aria-current="true" @endif>
                <span>{{ $reviews[$group] }} · {{ $reconciliation[$group]->count() }} phiếu</span>
                <strong>{{ $money($value) }}</strong>
            </a>
        @endforeach
        <a href="#report-results" data-review="net"><span>Thu ròng theo ngày ghi</span><strong>{{ $money($credit + $refunded) }}</strong></a>
        <div><span>Doanh số theo ngày tạo đơn</span><strong>{{ $money($sales) }}</strong></div>
    </div>
    <div class="reconcile-groups">
        @foreach(['outstanding','to_refund','duplicates'] as $group)
            @php
                $isDuplicate = $group === 'duplicates';
                $rowCount = $isDuplicate ? $reconciliation['duplicate_count'] : $reconciliation[$group]->count();
            @endphp
            <a href="{{ $reviewUrl($group) }}" data-review="{{ $group }}" @if($review === $group) aria-current="true" @endif>
                <span>{{ $reviews[$group] }}</span>
                <strong>{{ $rowCount }} {{ $isDuplicate ? 'mã' : 'đơn' }}@unless($isDuplicate) · {{ $money($reconciliation[$group]->sum(fn ($row) => (int) $row[3])) }}@endunless</strong>
                <x-icon name="arrow"/>
            </a>
        @endforeach
    </div>
    <p class="reconcile-copy">
        Thu và hoàn theo ngày ghi phiếu. Khoản còn thu và cần hoàn lấy đơn tạo trong kỳ, tính số dư hiện tại kể cả phiếu ngoài kỳ.
        @if($reconciliation['unverified']) Chưa tính {{ $reconciliation['unverified'] }} đơn đã giao chưa đối soát. @endif
        @if($fromLocal)<a href="{{ route('admin.index',['reports','type'=>'receipts','range'=>'all']) }}">Rà tất cả ngày</a>@endif
    </p>
</section>
@if($review)
    @php
        $orderGroup = in_array($review, ['outstanding','to_refund'], true);
        $groupColumns = $orderGroup
            ? ['Mã đơn','Ngày tạo','Trạng thái',$reviews[$review].' (VND)','Đã thu ròng (VND)','Tổng đơn (VND)']
            : $columns;
        $entries = $reconciliation[$review];
        $reviewRows = new \Illuminate\Pagination\LengthAwarePaginator(
            $entries->forPage(max(1,request()->integer('review_page',1)), 50),
            $entries->count(), 50, max(1,request()->integer('review_page',1)),
            ['path'=>request()->url(), 'pageName'=>'review_page', 'fragment'=>'review',
             'query'=>['type'=>'receipts','review'=>$review] + $rangeParams]
        );
    @endphp
    <section class="ops-panel reconcile-detail" id="review" tabindex="-1">
        <div class="ops-panel-heading">
            <h2>{{ $reviews[$review] }} · {{ $entries->count() }} {{ $orderGroup ? 'đơn' : 'phiếu' }}</h2>
            <a href="{{ $receiptUrl }}#close-out">Về đối chiếu</a>
        </div>
        @if($review === 'duplicates')
            <p class="reconcile-copy">Các phiếu chuyển khoản cũ trùng mã sau khi chuẩn hóa và chưa rõ nguồn nhận. Hiện cả phiếu ngoài kỳ cùng mã. Đối chiếu chứng từ gốc trước khi xử lý. Số tiền trên sổ vẫn giữ nguyên.</p>
        @elseif($review === 'to_refund')
            <p class="reconcile-copy">Đơn hủy hoặc từ chối vẫn còn tiền đã thu. Chỉ ghi phiếu hoàn sau khi kiểm tra tiền thực trả.</p>
        @endif
        @include('admin.operations.report-grid', [
            'gridType'=>$orderGroup ? 'balances' : 'receipts', 'gridRows'=>$reviewRows,
            'gridColumns'=>$groupColumns, 'gridLabel'=>$reviews[$review],
        ])
        @if($reviewRows->hasPages())
            <nav class="reconcile-pages" aria-label="Trang đối chiếu">
                @if($reviewRows->previousPageUrl())<a href="{{ $reviewRows->previousPageUrl() }}">Trang trước</a>@endif
                <span>Trang {{ $reviewRows->currentPage() }} / {{ $reviewRows->lastPage() }}</span>
                @if($reviewRows->nextPageUrl())<a href="{{ $reviewRows->nextPageUrl() }}">Trang sau</a>@endif
            </nav>
        @endif
    </section>
@endif
<p class="reconcile-footnote">Đơn hủy / từ chối {{ ($counts['cancelled']??0)+($counts['rejected']??0) }} · Khách mới / quay lại {{ $newCustomers }} / {{ $returning }}. Thu ròng gồm mọi phương thức, chưa xác định tiền mặt trong két.</p>
