<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class OperationsReport
{
    public const TYPES = ['orders' => 'Đơn hàng', 'cancellations' => 'Đơn hủy / từ chối', 'items' => 'Món đã bán', 'customers' => 'Khách mua hàng', 'promotions' => 'Ưu đãi đã dùng', 'inventory' => 'Số lượng có thể bán hiện tại', 'receipts' => 'Thu / hoàn tiền'];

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

        return [['Mã đơn', 'Ngày tạo', 'Trạng thái', 'Giá trị đơn (VND)', 'Đã thu ròng (VND)', 'Thanh toán'], (clone $orders)->orderBy('id')->get()->map(fn ($r) => [$r->id, ShopSettings::time($r->created_at), OrderOperations::STATUSES[$r->status], $r->total * 1000, DB::table('order_payments')->where('bill_id', $r->id)->sum('amount'), OrderOperations::PAYMENTS[$r->payment_status]])];
    }
}
