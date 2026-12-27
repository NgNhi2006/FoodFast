<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperationsReport
{
    public const TYPES = ['orders' => 'Đơn hàng', 'cancellations' => 'Đơn hủy / từ chối', 'items' => 'Món đã bán', 'customers' => 'Khách mua hàng', 'promotions' => 'Ưu đãi đã dùng', 'inventory' => 'Số lượng có thể bán hiện tại', 'receipts' => 'Thu / hoàn tiền'];

    /** Receipt dates select cash flows. Order dates select bills with an outstanding balance today. */
    public static function reconcile(Builder $orders, Collection $receipts): array
    {
        $credits = $receipts->filter(fn ($row) => $row[3] > 0);
        $refunds = $receipts->filter(fn ($row) => $row[3] < 0);
        $balances = DB::table('order_payments')->selectRaw('bill_id, SUM(amount) AS net')->groupBy('bill_id');
        $open = (clone $orders)->leftJoinSub($balances, 'balances', 'balances.bill_id', '=', 'bill.id')
            ->whereIn('bill.status', ['completed', 'cancelled', 'rejected'])
            ->select(['bill.id', 'bill.status', 'bill.created_at', 'bill.payment_status', 'bill.total'])
            ->selectRaw('COALESCE(balances.net, 0) AS net')->orderBy('bill.id')->get();
        $outstanding = $open->filter(fn ($bill) => $bill->status === 'completed'
            && $bill->payment_status !== 'unknown' && $bill->total * 1000 > $bill->net);
        $toRefund = $open->filter(fn ($bill) => $bill->status !== 'completed' && $bill->net > 0);
        $mapOrder = fn ($bill) => [
            $bill->id, ShopSettings::time($bill->created_at), OrderOperations::STATUSES[$bill->status],
            $bill->status === 'completed' ? $bill->total * 1000 - $bill->net : (int) $bill->net,
            (int) $bill->net, $bill->total * 1000,
        ];

        // New credits already have a unique source/transaction key. Historical
        // entries lack a reliable source: flag a match, never deduplicate money.
        $creditIds = $credits->pluck(0)->flip();
        $suspects = collect();
        if ($creditIds->isNotEmpty()) {
            $suspects = DB::table('order_payments as p')->join('bill as b', 'b.id', '=', 'p.bill_id')
                ->where('b.pttt', OrderOperations::PREPAY)->where('p.amount', '>', 0)
                ->whereNull('p.transfer_key')->whereNotNull('p.reference')->orderByDesc('p.id')
                ->get(['p.id', 'p.bill_id', 'p.reference', 'p.amount', 'p.created_at', 'p.actor'])
                ->groupBy(fn ($p) => OrderOperations::normalizeReference($p->reference))
                ->filter(fn ($group, $code) => $code !== '' && $group->count() > 1
                    && $group->contains(fn ($p) => $creditIds->has($p->id)));
        }

        return [
            'credits' => $credits, 'refunds' => $refunds,
            'outstanding' => $outstanding->map($mapOrder), 'to_refund' => $toRefund->map($mapOrder),
            'unverified' => $open->where('status', 'completed')->where('payment_status', 'unknown')->count(),
            'duplicate_count' => $suspects->count(),
            'duplicates' => $suspects->collapse()->map(fn ($p) => [
                $p->id, $p->bill_id, ShopSettings::time($p->created_at), $p->amount, $p->actor, $p->reference,
            ]),
        ];
    }

    public static function dataset(string $type, $orders, ?array $dates = null): array
    {
        $ids = (clone $orders)->select('id');
        if ($type === 'receipts') {
            $q = DB::table('order_payments');
            if ($dates && $dates[0]) {
                $q->whereBetween('created_at', $dates);
            }

            return [['Chứng từ', 'Mã đơn', 'Ngày thu / hoàn', 'Số tiền (VND)', 'Người ghi nhận', 'Tham chiếu'], $q->orderByDesc('id')->get()->map(fn ($r) => [$r->id, $r->bill_id, ShopSettings::time($r->created_at), $r->amount, $r->actor, $r->reference])];
        }
        if ($type === 'inventory') {
            return [['Mã món', 'Tên món', 'Còn có thể bán', 'Ngưỡng cảnh báo'], DB::table('sanpham1')->whereNull('deleted_at')->orderBy('tensp')->get()->map(fn ($r) => [$r->masp, $r->tensp, $r->stock ?? 'Không giới hạn', $r->low_stock])];
        }
        if ($type === 'items') {
            $q = DB::table('cart')->whereIn('idbill', (clone $orders)->where('status', 'completed')->select('id'))->select('tensp')->selectRaw('SUM(soluong) quantity, SUM(thanhtien) sales')->groupBy('tensp')->orderByDesc('quantity');

            return [['Món', 'Số lượng', 'Giá trị món (VND)'], $q->get()->map(fn ($r) => [$r->tensp, $r->quantity, $r->sales])];
        }
        if ($type === 'customers') {
            $q = DB::table('order_accounts')->join('bill', 'bill.id', '=', 'order_accounts.bill_id')->whereIn('bill.id', $ids)->where('status', 'completed')->select('tendangnhap')->selectRaw('COUNT(*) orders,SUM(total)*1000 sales')->groupBy('tendangnhap')->orderByDesc('sales');

            return [['Tài khoản khách', 'Đơn hoàn thành', 'Chi tiêu (VND)'], $q->get()->map(fn ($r) => [$r->tendangnhap, $r->orders, $r->sales])];
        }
        if ($type === 'promotions') {
            $q = (clone $orders)->whereNotNull('promotion_code')->select('promotion_code')->selectRaw('COUNT(*) uses,SUM(discount)*1000 discount')->groupBy('promotion_code');

            return [['Mã', 'Số đơn dùng mã (gồm đơn hủy)', 'Tổng giảm giá đã chốt (VND)'], $q->get()->map(fn ($r) => [$r->promotion_code, $r->uses, $r->discount])];
        }
        if ($type === 'cancellations') {
            return [['Mã đơn', 'Ngày tạo', 'Trạng thái', 'Giá trị đơn (VND)', 'Lý do'], (clone $orders)->whereIn('status', ['cancelled', 'rejected'])->orderByDesc('id')->get()->map(fn ($r) => [$r->id, ShopSettings::time($r->created_at), OrderOperations::STATUSES[$r->status], $r->total * 1000, $r->cancel_reason])];
        }

        $bills = (clone $orders)->select('bill.*')->selectSub(
            DB::table('order_payments')->whereColumn('bill_id', 'bill.id')->selectRaw('COALESCE(SUM(amount), 0)'),
            'net_paid'
        )->orderBy('id')->get();

        return [['Mã đơn', 'Ngày tạo', 'Trạng thái', 'Giá trị đơn (VND)', 'Đã thu ròng (VND)', 'Thanh toán'], $bills->map(fn ($r) => [$r->id, ShopSettings::time($r->created_at), OrderOperations::STATUSES[$r->status], $r->total * 1000, (int) $r->net_paid, OrderOperations::PAYMENTS[$r->payment_status]])];
    }
}
