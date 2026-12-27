@php
    $canOpenOrder = \App\Support\OperationsAccess::allows($currentAccount,'orders');
    [$primary, $secondary, $valueIndex, $orderIndex] = match ($gridType) {
        'receipts', 'ledger' => [1, 2, 3, 1],
        'orders', 'cancellations', 'balances' => [0, 1, 3, 0],
        'inventory' => [1, 0, 2, null],
        default => [0, 1, 2, null],
    };
    $showValue = static function ($key, $value) use ($gridColumns, $orderIndex, $gridType) {
        if ($value === null || $value === '') return '—';
        if ($key === $orderIndex || ($key === 0 && in_array($gridType, ['receipts','ledger'], true))) return '#'.$value;
        if (str_ends_with($gridColumns[$key], '(VND)')) return number_format((int)$value, 0, ',', '.').'đ';
        return $value;
    };
@endphp
@if($gridRows->isEmpty())
    <p class="reconcile-copy">Chưa có dữ liệu phù hợp.</p>
@else
    <div class="reconcile-grid" data-report-grid="{{ $gridType }}">
        <table class="reconcile-table" aria-label="{{ $gridLabel }}">
            <thead>
                <tr>
                    @foreach($gridColumns as $i=>$column)
                        <th scope="col" @class(['reconcile-amount'=>str_ends_with($column,'(VND)')])>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($gridRows as $row)
                    <tr @if($orderIndex !== null) data-order-id="{{ $row[$orderIndex] }}" @endif>
                        @foreach($row as $i=>$value)
                            <td @class(['reconcile-amount'=>str_ends_with($gridColumns[$i],'(VND)')])>
                                @if($i === $orderIndex && $canOpenOrder)
                                    <a href="{{ route('ops.order',$value) }}">{{ $showValue($i,$value) }}</a>
                                @else
                                    {{ $showValue($i,$value) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="reconcile-compact" role="region" aria-label="{{ $gridLabel }}">
            @foreach($gridRows as $row)
                <details class="reconcile-entry" @if($orderIndex !== null) data-order-id="{{ $row[$orderIndex] }}" @endif>
                    <summary>
                        <span>
                            <strong>{{ $orderIndex !== null ? 'Đơn ' : '' }}{{ $showValue($primary,$row[$primary]) }}</strong>
                            <small>{{ $orderIndex === null ? $gridColumns[$secondary].' ' : '' }}{{ $showValue($secondary,$row[$secondary]) }}</small>
                        </span>
                        <span class="reconcile-amount">
                            <small>{{ str_replace(' (VND)', '', $gridColumns[$valueIndex]) }}</small>
                            <strong>{{ $showValue($valueIndex,$row[$valueIndex]) }}</strong>
                        </span>
                        <x-icon name="chevron-down"/>
                    </summary>
                    <dl>
                        @foreach($row as $i=>$value)
                            <div><dt>{{ $gridColumns[$i] }}</dt><dd>{{ $showValue($i,$value) }}</dd></div>
                        @endforeach
                    </dl>
                    @if($orderIndex !== null && $canOpenOrder)
                        <a class="button button-outline" href="{{ route('ops.order',$row[$orderIndex]) }}">Mở đơn #{{ $row[$orderIndex] }}</a>
                    @endif
                </details>
            @endforeach
        </div>
    </div>
@endif
