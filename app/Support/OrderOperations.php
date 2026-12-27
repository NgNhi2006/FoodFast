<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderOperations
{
    public const STATUSES = ['legacy' => 'Chưa phân loại', 'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'ready' => 'Sẵn sàng giao', 'delivering' => 'Đang giao', 'delivery_failed' => 'Giao thất bại', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy', 'rejected' => 'Từ chối'];

    public const PAYMENTS = ['unknown' => 'Chưa đối soát', 'unpaid' => 'Chưa thu', 'partial' => 'Thu một phần', 'paid' => 'Đã thu', 'no_charge' => 'Không cần thu', 'refund_due' => 'Cần hoàn', 'refunded' => 'Đã hoàn'];

    public const PAYMENT_TIMEOUT_MINUTES = 15;

    public const PAYMENT_QR = [
        'account_number' => '0862744098',
        'account_name' => 'Bếp Sớm',
        'image' => 'brand/payment-qr.svg',
    ];

    public const PAYMENT_METHODS = [
        ['id' => 'cod', 'code' => 0, 'title' => 'Thanh toán khi nhận hàng (COD)', 'description' => 'Trả tiền khi bạn nhận được món.', 'icon' => 'box', 'show_qr' => false],
        ['id' => 'prepaid', 'code' => self::PREPAY, 'title' => 'Thanh toán trước qua chuyển khoản', 'icon' => 'bank', 'show_qr' => false],
        ['id' => 'momo', 'code' => 1, 'title' => 'Ví điện tử MoMo', 'description' => 'Quét mã QR hoặc thanh toán nhanh qua ứng dụng MoMo.', 'icon' => 'momo', 'show_qr' => true],
        ['id' => 'bank', 'code' => 2, 'title' => 'Chuyển khoản ngân hàng', 'description' => 'Chuyển khoản nhanh 24/7 qua mã VietQR.', 'icon' => 'bank', 'show_qr' => true],
        ['id' => 'card', 'code' => 3, 'title' => 'Thẻ Visa / Mastercard', 'description' => 'Thanh toán trực tuyến qua thẻ quốc tế.', 'icon' => 'credit', 'show_qr' => true],
    ];

    public const PREPAY = 4;

    public static function forCustomer(string $username): Builder
    {
        return DB::table('bill')->whereIn('id', DB::table('order_accounts')
            ->select('bill_id')->where('tendangnhap', $username));
    }

    public static function paymentMethod(?string $id = null): array
    {
        foreach (self::PAYMENT_METHODS as $method) {
            if ($method['id'] === $id) {
                return $method;
            }
        }

        return self::PAYMENT_METHODS[0];
    }

    public static function paymentMethodByCode(int $code): array
    {
        foreach (self::PAYMENT_METHODS as $method) {
            if ($method['code'] === $code) {
                return $method;
            }
        }

        return self::PAYMENT_METHODS[0];
    }

    public static function paymentDeadline(object $order): ?\Carbon\Carbon
    {
        if (empty($order->created_at)) {
            return null;
        }

        return \Carbon\Carbon::parse($order->created_at, 'UTC')->addMinutes(self::PAYMENT_TIMEOUT_MINUTES);
    }

    public static function orderCode(object $order): string
    {
        $id = str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
        if (empty($order->created_at)) {
            return 'DH-'.$id;
        }
        $date = \Carbon\Carbon::parse($order->created_at, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('dmy');

        return 'DH'.$date.'-'.$id;
    }

    public const NEXT = [
        'legacy' => ['pending', 'confirmed', 'completed', 'cancelled'],
        'pending' => ['confirmed', 'rejected', 'cancelled'], 'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['ready', 'cancelled'], 'ready' => ['delivering', 'cancelled'],
        'delivering' => ['completed', 'delivery_failed', 'cancelled'],
        'delivery_failed' => ['delivering', 'cancelled'],
        'completed' => [], 'cancelled' => [], 'rejected' => [],
    ];

    public static function event(int $id, string $action, ?string $detail = null): void
    {
        DB::table('order_events')->insert(['bill_id' => $id, 'actor' => session('user'), 'action' => $action, 'detail' => $detail, 'created_at' => now()]);
        Audit::record($action, 'orders', (string) $id);
    }

    public static function checkoutQuote(array $cart, int $fee, int $discount = 0, string $promotion = ''): array
    {
        $items = [];
        foreach ($cart as $id => $item) {
            $items[$id] = ['price' => (int) $item['price'], 'quantity' => (int) $item['quantity']];
        }

        return ['items' => $items, 'fee' => $fee, 'discount' => $discount, 'promotion' => $promotion];
    }

    public static function preview(array $cart, string $code, string $customer): array
    {
        return DB::transaction(function () use ($cart, $code, $customer) {
            [$lines, $subtotal, $discount, $code, $fee] = self::price(array_column($cart, 'quantity', 'id'), $code, $customer);
            foreach ($lines as [$product, $quantity]) {
                if ((int) $cart[$product->masp]['price'] !== (int) $product->dongiamoi) {
                    self::fail('Giá món đã đổi. Xóa mã và kiểm tra lại giá khi đặt hàng.');
                }
            }

            return self::checkoutQuote($cart, $fee, $discount, $code);
        });
    }

    private static function price(array $quantities, string $promotion, ?string $customer): array
    {
        $lines = [];
        $subtotal = 0;
        ksort($quantities);
        foreach ($quantities as $productId => $quantity) {
            if (! $quantity) {
                continue;
            }
            $p = DB::table('sanpham1')->where('masp', $productId)->lockForUpdate()->first();
            if (! $p || ! $p->enable || $p->deleted_at || ! DB::table('sanpham_nhom')->where('id', $p->nhom_id)->where('visible', true)->exists()) {
                self::fail('Một món không còn bán. Hãy cập nhật lại thực đơn.');
            }
            if (! ShopSettings::productAvailable($p)) {
                self::fail($p->tensp.' không bán trong khung giờ hiện tại.');
            }
            if ($quantity < 1 || $quantity > 999) {
                self::fail('Số lượng mỗi món phải từ 1 đến 999.');
            }
            if ($p->stock !== null && $p->stock < $quantity) {
                self::fail($p->tensp.' chỉ còn '.$p->stock.' '.$p->unit.'.');
            }
            $subtotal += $p->dongiamoi * $quantity;
            $lines[] = [$p, $quantity];
        }
        if (! $lines) {
            self::fail('Chọn ít nhất một món để tạo đơn.');
        }
        $settings = ShopSettings::assertOrdering($subtotal);
        $discount = 0;
        $code = strtoupper(trim($promotion));
        if ($code !== '') {
            $promo = DB::table('shop_promotions')->where('code', $code)->lockForUpdate()->first();
            if (! $promo || ! $promo->active || now()->lt($promo->starts_at) || now()->gt($promo->ends_at) || $promo->used >= $promo->usage_limit || $subtotal < $promo->minimum) {
                self::fail('Mã ưu đãi không hợp lệ, đã hết lượt hoặc chưa đủ giá trị đơn tối thiểu.');
            }
            $customers = json_decode($promo->customer_ids ?? '[]', true);
            if ($customers && ! in_array($customer, $customers, true)) {
                self::fail('Mã này không áp dụng cho tài khoản khách đã chọn.');
            }
            $productIds = json_decode($promo->product_ids ?? '[]', true);
            $categories = json_decode($promo->category_ids ?? '[]', true);
            $eligible = 0;
            foreach ($lines as [$product,$quantity]) {
                if ((! $productIds && ! $categories) || in_array((string) $product->masp, $productIds, true) || in_array((int) $product->nhom_id, $categories, true)) {
                    $eligible += $product->dongiamoi * $quantity;
                }
            }
            if (! $eligible) {
                self::fail('Trong đơn chưa có món thuộc phạm vi mã ưu đãi.');
            }
            $discount = $promo->type === 'percent' ? (int) floor($eligible * $promo->value / 100) : $promo->value;
            $discount = min($eligible, $discount, $promo->maximum ?? $eligible);
        }
        $fee = (int) ($settings['delivery_fee'] ?? 0);
        if ($subtotal + $fee > 2000000) {
            self::fail('Giá trị đơn vượt giới hạn 2.000.000.000đ. Hãy chia thành các đơn nhỏ hơn.');
        }

        return [$lines, $subtotal, $discount, $code, $fee];
    }

    public static function create(array $data, array $quantities, string $key, ?string $customer = null, ?array $approvedQuote = null): int
    {
        return DB::transaction(function () use ($data, $quantities, $key, $customer, $approvedQuote) {
            // Serialize submissions by this authenticated actor, then check the unique request key.
            DB::table('taikhoan')->where('tendangnhap', session('user'))->lockForUpdate()->first();
            $existing = DB::table('bill')->where('request_key', $key)->first();
            if ($existing) {
                return $existing->id;
            }
            [$lines, $subtotal, $discount, $code, $fee] = self::price($quantities, $data['promotion_code'] ?? '', $customer);
            if ($approvedQuote !== null) {
                $pricedItems = [];
                foreach ($lines as [$product, $quantity]) {
                    $pricedItems[$product->masp] = ['price' => $product->dongiamoi, 'quantity' => $quantity];
                }
                $quote = self::checkoutQuote($pricedItems, $fee, $discount, $code);
                $approvedItems = $approvedQuote['items'] ?? [];
                if (! is_array($approvedItems)) {
                    $approvedItems = [];
                }
                ksort($approvedItems);
                ksort($quote['items']);
                if ($approvedItems !== $quote['items']
                    || ($approvedQuote['fee'] ?? null) !== $fee
                    || ($approvedQuote['discount'] ?? null) !== $discount
                    || ($approvedQuote['promotion'] ?? null) !== $code) {
                    throw new CheckoutPriceChanged($quote);
                }
            }
            if ($code !== '') {
                DB::table('shop_promotions')->where('code', $code)->increment('used');
            }
            $paymentMethod = self::paymentMethod(($data['payment_method'] ?? '') === 'prepaid' ? 'prepaid' : 'cod');
            $total = $subtotal - $discount + $fee;
            $id = DB::table('bill')->insertGetId([
                'delivery_latitude' => $data['delivery_latitude'] ?? null,
                'delivery_longitude' => $data['delivery_longitude'] ?? null,
                'name' => $data['name'], 'address' => $data['address'], 'tel' => $data['tel'], 'email' => $data['email'],
                'total' => $total, 'pttt' => $paymentMethod['code'], 'status' => 'pending', 'payment_status' => $total === 0 ? 'no_charge' : 'unpaid',
                'customer_note' => $data['customer_note'] ?? null, 'delivery_fee' => $fee, 'discount' => $discount,
                'promotion_code' => $code ?: null, 'request_key' => $key, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($lines as [$p, $quantity]) {
                DB::table('cart')->insert(['idbill' => $id, 'product_id' => $p->masp, 'tensp' => mb_substr($p->tensp, 0, 100),
                    'img' => $p->img1, 'dongia' => $p->dongiamoi, 'soluong' => $quantity, 'thanhtien' => $p->dongiamoi * $quantity * 1000, 'stock_reserved' => $p->stock !== null]);
                if ($p->stock !== null) {
                    DB::table('sanpham1')->where('masp', $p->masp)->decrement('stock', $quantity);
                    self::stock($p->masp, -$quantity, $p->stock - $quantity, 'Đặt đơn #'.$id);
                }
            }
            if ($customer) {
                DB::table('order_accounts')->insert(['bill_id' => $id, 'tendangnhap' => $customer]);
            }
            self::event($id, 'order_created', 'Đơn mới · '.$paymentMethod['title']);

            return $id;
        }, 3);
    }

    public static function transition(int $id, string $next, int $version, ?string $reason = null, bool $customer = false): void
    {
        DB::transaction(function () use ($id, $next, $version, $reason, $customer) {
            $o = DB::table('bill')->where('id', $id)->lockForUpdate()->first();
            abort_unless($o, 404);
            if ($o->status === $next) {
                return;
            }
            if ($version !== (int) $o->version) {
                self::fail('Đơn đã được người khác cập nhật. Tải lại để xem trạng thái mới.');
            }
            if ($customer && ! in_array($o->status, ['pending'])) {
                self::fail('Đơn đã được tiếp nhận. Vui lòng liên hệ cửa hàng để yêu cầu hủy.');
            }
            if (! in_array($next, self::NEXT[$o->status] ?? [])) {
                self::fail('Không thể chuyển từ '.(self::STATUSES[$o->status] ?? $o->status).' sang '.(self::STATUSES[$next] ?? $next).'.');
            }
            if (in_array($next, ['cancelled', 'rejected']) && ! trim($reason ?? '')) {
                self::fail('Nhập lý do hủy hoặc từ chối đơn.');
            }
            if ($next === 'delivery_failed' && ! trim($reason ?? '')) {
                self::fail('Nhập lý do giao thất bại để quầy xử lý.');
            }
            // All payment and item writes take the same order lock. Recheck the ledger
            // even when the displayed payment status was "paid" before a refund.
            if ((int) $o->pttt === self::PREPAY && in_array($next, ['confirmed', 'preparing', 'ready', 'delivering', 'completed'], true)) {
                $due = (int) $o->total * 1000 - (int) DB::table('order_payments')->where('bill_id', $id)->sum('amount');
                if ($due > 0) {
                    self::fail('Đơn trả trước còn thiếu '.number_format($due, 0, ',', '.').'đ. Đối chiếu giao dịch trước khi tiếp tục.');
                }
            }
            if (in_array($next, ['cancelled', 'rejected'])) {
                foreach (DB::table('cart')->where('idbill', $id)->where('stock_reserved', true)->orderBy('product_id')->lockForUpdate()->get() as $line) {
                    $p = DB::table('sanpham1')->where('masp', $line->product_id)->lockForUpdate()->first();
                    if ($p && $p->stock !== null && in_array($o->status, ['pending', 'confirmed'])) {
                        DB::table('sanpham1')->where('masp', $p->masp)->increment('stock', $line->soluong);
                        self::stock($p->masp, $line->soluong, $p->stock + $line->soluong, 'Hoàn do hủy đơn #'.$id);
                    } elseif ($p && $p->stock !== null) {
                        self::stock($p->masp, 0, $p->stock, 'Hủy đơn #'.$id.' sau khi bếp bắt đầu: không tự hoàn món đã chuẩn bị');
                    }
                    DB::table('cart')->where('id', $line->id)->update(['stock_reserved' => false]);
                }
            }
            $currentReason = match ($next) {
                'cancelled', 'rejected', 'delivery_failed' => $reason,
                'delivering' => $o->status === 'delivery_failed' ? null : $o->cancel_reason,
                default => $o->cancel_reason,
            };
            DB::table('bill')->where('id', $id)->update([
                'status' => $next, 'version' => $o->version + 1, 'updated_at' => now(),
                'cancel_reason' => $currentReason,
            ]);
            self::syncPayment($id);
            self::event($id, 'status_changed', self::STATUSES[$o->status].' → '.self::STATUSES[$next].($reason ? ' · '.$reason : ''));
        }, 3);
    }

    public static function normalizeReference(?string $value): string
    {
        return mb_strtoupper(preg_replace('/[^\p{L}\p{N}]/u', '', $value ?? '') ?? '');
    }

    private static function transferKey(?string $reference, bool $verified): string
    {
        $code = self::normalizeReference($reference);
        if ($code === '' || preg_match('/^BS[0-9]+$/', $code)) {
            throw ValidationException::withMessages(['reference' => 'Nhập mã giao dịch do ngân hàng cấp, khác nội dung chuyển khoản BS kèm mã đơn.']);
        }
        if (! $verified) {
            throw ValidationException::withMessages(['verified' => 'Hãy đối chiếu số tiền và mã giao dịch với thông báo tiền về.']);
        }

        // Only the server chooses the receiving account. A shop without published
        // bank details has one shared manual source, never one per cashier or order.
        $bank = self::normalizeReference(config('services.transfer.bank'));
        $number = self::normalizeReference(config('services.transfer.number'));
        $source = $bank !== '' && $number !== '' ? $bank.':'.$number : 'manual';
        $key = hash('sha256', $source.':'.$code);
        $receipt = DB::table('order_payments')->where('transfer_key', $key)->first();
        if ($receipt) {
            self::duplicateTransfer($receipt);
        }

        // Before this guard the receiving account was not stored. Never infer it
        // or rewrite old receipts. Escalate matching historical credits for review.
        $historical = DB::table('order_payments as p')->join('bill as b', 'b.id', '=', 'p.bill_id')
            ->where('b.pttt', self::PREPAY)->whereNull('p.transfer_key')->where('p.amount', '>', 0)
            ->whereNotNull('p.reference')->select('p.id', 'p.bill_id', 'p.reference');
        foreach ($historical->cursor() as $prior) {
            if (self::normalizeReference($prior->reference) === $code) {
                self::duplicateTransfer($prior);
            }
        }

        return $key;
    }

    private static function duplicateTransfer(object $receipt): never
    {
        $errors = ['order' => 'Mã giao dịch đã được ghi nhận. Không cộng tiền lần nữa. Hãy đối chiếu với người phụ trách.'];
        if (OperationsAccess::allows(Account::find(session('user')), 'orders')) {
            $errors['order'] = "Mã giao dịch đã có trên phiếu #{$receipt->id} của đơn #{$receipt->bill_id}. Không cộng tiền lần nữa.";
            if (request()->expectsJson()) {
                $errors['duplicate_order_id'] = (string) $receipt->bill_id;
                $errors['duplicate_receipt_id'] = (string) $receipt->id;
            }
        }
        throw ValidationException::withMessages($errors);
    }

    public static function payment(int $id, int $amount, string $key, ?string $reference, ?string $note, bool $verified = false, ?int $version = null): void
    {
        DB::transaction(function () use ($id, $amount, $key, $reference, $note, $verified, $version) {
            $o = DB::table('bill')->where('id', $id)->lockForUpdate()->first();
            abort_unless($o, 404);
            $previous = DB::table('order_payments')->where('request_key', $key)->first();
            if ($previous) {
                if ((int) $previous->bill_id !== $id || (int) $previous->amount !== $amount || $previous->reference !== $reference || $previous->note !== $note) {
                    self::fail('Biểu mẫu đã dùng cho chứng từ khác. Tải lại và kiểm tra sổ trước khi tiếp tục.');
                }
                return;
            }
            $transferKey = (int) $o->pttt === self::PREPAY && $amount > 0 ? self::transferKey($reference, $verified) : null;
            if ($version !== null && $version !== (int) $o->version) {
                self::fail('Đơn hoặc số dư đã thay đổi. Tải lại và đối chiếu trước khi ghi chứng từ.');
            }
            $balance = (int) DB::table('order_payments')->where('bill_id', $id)->sum('amount');
            $cancelled = in_array($o->status, ['cancelled', 'rejected']);
            if (! $amount || $balance + $amount < 0 || $balance + $amount > $o->total * 1000 || ($cancelled && $amount > 0)) {
                self::fail('Số tiền vượt giá trị còn phải thu/hoàn của đơn.');
            }
            if ($amount < 0 && ! trim($note ?? '')) {
                self::fail('Nhập lý do hoàn tiền.');
            }
            try {
                DB::table('order_payments')->insert([
                    'bill_id' => $id, 'amount' => $amount, 'actor' => session('user'),
                    'reference' => $reference, 'note' => $note, 'request_key' => $key,
                    'transfer_key' => $transferKey, 'created_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                // Two different orders hold different locks. Read the winning
                // receipt with a current read even under MySQL REPEATABLE READ.
                if ($transferKey !== null && ($receipt = DB::table('order_payments')->where('transfer_key', $transferKey)->lockForUpdate()->first())) {
                    self::duplicateTransfer($receipt);
                }
                if (DB::table('order_payments')->where('request_key', $key)->lockForUpdate()->first()) {
                    self::fail('Biểu mẫu đã được sử dụng. Tải lại để kiểm tra sổ.');
                }
                throw $exception;
            }
            DB::table('bill')->where('id', $id)->update(['version' => $o->version + 1, 'updated_at' => now()]);
            self::syncPayment($id);
            self::event($id, 'payment_recorded', number_format($amount, 0, ',', '.').'đ · '.($reference ?? '').' · '.($note ?? ''));
        }, 3);
    }

    public static function editItems(int $id, array $quantities, int $version): void
    {
        DB::transaction(function () use ($id, $quantities, $version) {
            $o = DB::table('bill')->where('id', $id)->lockForUpdate()->first();
            abort_unless($o, 404);
            if ($o->status !== 'pending' || $o->version !== $version) {
                self::fail('Chỉ sửa món của đơn chờ xác nhận, trên phiên bản mới nhất. Tải lại đơn để kiểm tra.');
            }
            if ($o->promotion_code) {
                self::fail('Đơn có ưu đãi đã chốt. Hãy hủy và tạo lại đơn để tính đúng điều kiện mã.');
            }
            $old = DB::table('cart')->where('idbill', $id)->get()->keyBy('product_id');
            if ($old->has('')) {
                self::fail('Đơn cũ thiếu mã món, không thể sửa món tự động.');
            }
            $ids = array_unique(array_merge(array_keys($quantities), $old->keys()->all()));
            sort($ids);
            $new = [];
            $total = 0;
            foreach ($ids as $pid) {
                $quantity = (int) ($quantities[$pid] ?? 0);
                $line = $old->get($pid);
                $p = DB::table('sanpham1')->where('masp', $pid)->lockForUpdate()->first();
                if (! $p || $p->deleted_at || ! $p->enable) {
                    if ($quantity) {
                        self::fail('Món đã ngừng bán, hãy bỏ món hoặc chọn món khác.');
                    }
                }
                $reserved = $line && $line->stock_reserved ? (int) $line->soluong : 0;
                if ($p && $p->stock !== null) {
                    $balance = $p->stock + $reserved - $quantity;
                    if ($balance < 0) {
                        self::fail('Không đủ số lượng '.$p->tensp.'.');
                    }
                    DB::table('sanpham1')->where('masp', $pid)->update(['stock' => $balance]);
                    if ($reserved !== $quantity) {
                        self::stock($pid, $reserved - $quantity, $balance, 'Sửa món đơn #'.$id);
                    }
                }
                if (! $quantity) {
                    continue;
                }
                if (! $line && ! ShopSettings::productAvailable($p)) {
                    self::fail('Món thêm không bán trong khung giờ hiện tại.');
                }
                if (! DB::table('sanpham_nhom')->where('id', $p->nhom_id)->where('visible', true)->exists()) {
                    self::fail('Món thuộc danh mục đang ẩn.');
                }
                $price = $line?->dongia ?? $p->dongiamoi;
                $new[] = ['idbill' => $id, 'product_id' => $pid, 'tensp' => $line?->tensp ?? mb_substr($p->tensp, 0, 100), 'img' => $line?->img ?? $p->img1, 'dongia' => $price, 'soluong' => $quantity, 'thanhtien' => $price * $quantity * 1000, 'stock_reserved' => $p->stock !== null];
                $total += $price * $quantity;
            }
            if (! $new) {
                self::fail('Đơn phải có ít nhất một món.');
            }
            $total += $o->delivery_fee;
            if ($total > 2000000) {
                self::fail('Giá trị đơn vượt giới hạn 2.000.000.000đ.');
            }
            if (DB::table('order_payments')->where('bill_id', $id)->sum('amount') > $total * 1000) {
                self::fail('Giá trị mới thấp hơn tiền đã thu. Hoàn phần chênh lệch trước khi sửa.');
            }
            DB::table('cart')->where('idbill', $id)->delete();
            DB::table('cart')->insert($new);
            DB::table('bill')->where('id', $id)->update(['total' => $total, 'version' => $version + 1, 'updated_at' => now()]);
            self::syncPayment($id);
            self::event($id, 'items_updated', 'Đã sửa món; giữ đơn giá đã chốt cho món cũ, món thêm dùng giá hiện tại.');
        }, 3);
    }

    public static function syncPayment(int $id): void
    {
        $o = DB::table('bill')->where('id', $id)->first();
        $entries = DB::table('order_payments')->where('bill_id', $id);
        $balance = (int) (clone $entries)->sum('amount');
        $cancelled = in_array($o->status, ['cancelled', 'rejected']);
        $status = match (true) {
            $cancelled && $balance > 0 => 'refund_due',
            $cancelled => $entries->exists() ? 'refunded' : 'unpaid',
            (int) $o->total === 0 && $o->request_key !== null => 'no_charge',
            $balance > 0 && $balance >= $o->total * 1000 => 'paid',
            $balance > 0 => 'partial',
            $o->payment_status === 'unknown' => 'unknown',
            default => 'unpaid',
        };
        DB::table('bill')->where('id', $id)->update(['payment_status' => $status]);
    }

    public static function stock(string $id, int $delta, ?int $balance, string $reason): void
    {
        DB::table('stock_movements')->insert(['product_id' => $id, 'delta' => $delta, 'balance' => $balance, 'actor' => session('user'), 'reason' => $reason, 'created_at' => now()]);
    }

    public static function fail(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }
}
