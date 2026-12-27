<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DeliveryAddress;
use App\Models\Product;
use App\Support\CheckoutPriceChanged;
use App\Support\OrderOperations;
use App\Support\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    private function total(array $cart): int
    {
        return array_sum(array_map(fn ($item) => (int) $item['price'] * (int) $item['quantity'], $cart));
    }

    private function unavailableProductIds(array $cart): array
    {
        if (! $cart) {
            return [];
        }

        return array_diff(array_keys($cart), Product::sellable()->whereIn('masp', array_keys($cart))->pluck('masp')->all());
    }

    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $preview = $request->session()->get('checkout_price_preview', []);
        $checkoutQuote = OrderOperations::checkoutQuote(
            $cart,
            (int) (ShopSettings::get('operations')['delivery_fee'] ?? 0),
            $preview['discount'] ?? 0,
            $preview['promotion'] ?? '',
        );

        $addresses = DeliveryAddress::forAccount($request->session()->get('user'))->get();
        $selectedId = $request->old('address_id', $request->query('address'));
        $selected = is_numeric($selectedId) ? $addresses->firstWhere('id', (int) $selectedId) : null;

        return view('store.cart', [
            'addresses' => $addresses,
            'selectedAddress' => $selected ?? $addresses->first(),
            'cart' => $cart,
            'unavailableProductIds' => $this->unavailableProductIds($cart),
            'checkoutRecovery' => $request->session()->get('checkout_recovery', []),
            'account' => Account::find($request->session()->get('user')),
            'checkoutQuote' => $checkoutQuote,
            'priceReview' => $preview !== [],
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['masp' => 'nullable|string|max:100', 'soluong' => 'required|integer|min:1|max:999', 'tensp' => 'nullable|string|max:200']);
        $product = isset($data['masp']) ? Product::findOrFail($data['masp']) : Product::where('tensp', $data['tensp'] ?? '')->firstOrFail();
        if (!$product->enable || $product->deleted_at || !\App\Models\Category::whereKey($product->nhom_id)->where('visible',true)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['soluong'=>'Món này hiện ngừng bán. Hãy chọn món khác.']);
        }
        if(!\App\Support\ShopSettings::productAvailable($product)) throw \Illuminate\Validation\ValidationException::withMessages(['soluong'=>'Món chưa bán trong khung giờ hiện tại.']);
        $cart = $request->session()->get('cart', []);
        $key = (string) $product->masp;
        $quantity = ($cart[$key]['quantity'] ?? 0) + (int) $data['soluong'];
        if ($product->stock !== null && $quantity > $product->stock) throw \Illuminate\Validation\ValidationException::withMessages(['soluong'=>'Món chỉ còn '.$product->stock.' phần.']);
        if ($quantity > 999) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Mỗi món tối đa 999 phần trong giỏ hàng.'], 422);
            }
            return back()->with('error', 'Mỗi món tối đa 999 phần trong giỏ hàng.');
        }
        $cart[$key] = ['id' => $key, 'name' => $product->tensp, 'image' => $product->img1, 'price' => (int) $product->dongiamoi, 'quantity' => $quantity];
        $request->session()->put('cart', $cart);
        $request->session()->put('checkout_key',(string)\Illuminate\Support\Str::uuid());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã thêm vào giỏ hàng',
                'name' => $product->tensp,
                'added' => (int) $data['soluong'],
                'quantity' => $quantity,
                'count' => array_sum(array_column($cart, 'quantity')),
            ]);
        }

        return back(fallback: route('catalog'))->with('success', 'Đã thêm món vào giỏ hàng.');
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate(['soluong' => 'required|integer|min:1|max:999']);
        $cart = $request->session()->get('cart', []);
        if (isset($cart[$id])) {
            $product = Product::sellable()->find($id);
            if (!$product || ($product->stock !== null && $data['soluong']>$product->stock)) throw \Illuminate\Validation\ValidationException::withMessages(['soluong'=>'Món ngừng bán hoặc không đủ số lượng. Hãy chọn lại.']);
            $cart[$id]['quantity'] = (int) $data['soluong'];
        }
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            if (! isset($cart[$id])) {
                return response()->json(['message' => 'Món này không còn trong giỏ hàng. Hãy tải lại trang.'], 409);
            }
            return response()->json([
                'quantity' => $cart[$id]['quantity'],
                'subtotal' => (int) $cart[$id]['price'] * (int) $cart[$id]['quantity'] * 1000,
                'total' => $this->total($cart) * 1000,
                'count' => array_sum(array_column($cart, 'quantity')),
            ]);
        }

        return back()->with('success', 'Đã cập nhật số lượng.');
    }

    public function remove(Request $request, string $id)
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart', array_filter(['address' => $request->integer('return_address')]))->with('success', 'Đã xóa món khỏi giỏ hàng.');
    }

    public function clear(Request $request)
    {
        $request->session()->forget(['cart', 'checkout_recovery']);

        return redirect()->route('cart')->with('success', 'Đã xóa giỏ hàng.');
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['promotion_code' => 'nullable|string|max:50']);
        $quote = OrderOperations::preview($request->session()->get('cart', []),
            $data['promotion_code'] ?? '', $request->session()->get('user'));

        return response()->json($quote)->header('Cache-Control', 'no-store');
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'hoten' => 'required|string|max:200',
            'address_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists(DeliveryAddress::class, 'id')
                ->where('account_id', $request->session()->get('user'))],
            'diachi' => 'required|string|max:200',
            'dienthoai' => 'required|string|max:50',
            'email' => 'required|email|max:100',
            'customer_note' => 'nullable|string|max:2000',
            'promotion_code' => 'nullable|string|max:50',
            'payment_method' => ['nullable', \Illuminate\Validation\Rule::in(['prepaid', 'cod'])],
            'checkout_quote' => 'nullable|string|json',
        ]);
        $cart = $request->session()->get('cart', []);
        if (! $cart) {
            return redirect()->route('cart')->with('error', 'Giỏ hàng đang trống. Hãy chọn món trước khi đặt hàng.');
        }
        $unavailable = $this->unavailableProductIds($cart);
        if ($unavailable || $request->session()->has('checkout_recovery')) {
            // Keep the last submitted choices while the customer replaces unavailable items.
            $request->session()->put('checkout_recovery', Arr::only($data, ['customer_note', 'payment_method']));
        }
        if ($unavailable) {
            return redirect()->route('cart')
                ->withInput(Arr::except($data, ['checkout_quote']))
                ->with('error', 'Một số món trong giỏ không còn trong thực đơn. Hãy xóa các món đó rồi đặt lại.');
        }
        $key=$request->session()->get('checkout_key');
        if(!$key) { $key=(string)\Illuminate\Support\Str::uuid(); $request->session()->put('checkout_key',$key); }
        // A form opened before the quote was introduced must review the amount first.
        $approvedQuote = isset($data['checkout_quote'])
            ? (array) json_decode($data['checkout_quote'], true)
            : [];

        $pin = isset($data['address_id'])
            ? DeliveryAddress::forAccount($request->session()->get('user'))->find($data['address_id'])
            : null;
        if ($pin?->full_address !== $data['diachi']) {
            $pin = null;
        }

        try {
            $id = OrderOperations::create([
                'delivery_latitude' => $pin?->latitude,
                'delivery_longitude' => $pin?->longitude,
                'payment_method' => $data['payment_method'] ?? 'cod',
                'name' => $data['hoten'],
                'address' => $data['diachi'],
                'tel' => $data['dienthoai'],
                'email' => $data['email'],
                'customer_note' => $data['customer_note'] ?? null,
                'promotion_code' => $data['promotion_code'] ?? null,
            ], array_column($cart, 'quantity', 'id'), $key, $request->session()->get('user'), $approvedQuote);
        } catch (CheckoutPriceChanged $change) {
            foreach ($change->quote['items'] as $productId => $price) {
                $cart[$productId]['price'] = $price['price'];
            }
            $request->session()->put('cart', $cart);

            return redirect()->route('cart')
                ->withInput($request->except('checkout_quote'))
                ->with('checkout_price_preview', $change->quote)
                ->with('error', $change->getMessage());
        }

        $request->session()->forget(['cart', 'checkout_recovery']);

        if ((int) $this->owned($request)->where('id', $id)->value('pttt') === OrderOperations::PREPAY) {
            return redirect()->route('orders.payment', $id)->with('success', 'Đã tạo đơn #'.$id.'.');
        }

        return redirect()->route('orders')->with('success', 'Đặt hàng thành công. Mã đơn hàng #'.$id.'.');
    }

    private function paymentSnapshot(object $order): array
    {
        $paidAmount = (int) DB::table('order_payments')->where('bill_id', $order->id)->sum('amount');
        $totalAmount = (int) $order->total * 1000;
        $deadline = \App\Support\OrderOperations::paymentDeadline($order);
        $remainingSeconds = $deadline ? max(0, (int) now('UTC')->diffInSeconds($deadline, false)) : 0;
        $isPaid = $order->payment_status === 'paid' || ($totalAmount > 0 && $paidAmount >= $totalAmount);
        $isCancelled = in_array($order->status, ['cancelled', 'rejected'], true);
        $isExpired = ! $isPaid && ! $isCancelled && $deadline !== null && $remainingSeconds <= 0;

        return [
            'paidAmount' => $paidAmount,
            'totalAmount' => $totalAmount,
            'amountDue' => max(0, $totalAmount - $paidAmount),
            'deadline' => $deadline,
            'remainingSeconds' => $remainingSeconds,
            'isPaid' => $isPaid,
            'isCancelled' => $isCancelled,
            'isExpired' => $isExpired,
        ];
    }

    public function payment(Request $request, int $id)
    {
        $order = $this->owned($request)->where('id', $id)->first();
        abort_unless($order, 404);
        if ((int) $order->pttt === OrderOperations::PREPAY) {
            return view('store.prepaid', ['order' => $order, 'account' => Account::findOrFail($request->session()->get('user')), 'transfer' => config('services.transfer')] + $this->paymentSnapshot($order));
        }

        return redirect()->route('orders')->with('success', 'Xem trạng thái đơn trong lịch sử. Nếu đã chuyển tiền cho đơn cũ, hãy liên hệ Bếp Sớm để đối soát.');
    }

    public function paymentStatus(Request $request, int $id)
    {
        $order = $this->owned($request)->where('id', $id)->first();
        abort_unless($order, 404);
        $snap = $this->paymentSnapshot($order);

        return response()->json([
            'payment_status' => $order->payment_status,
            'payment_label' => \App\Support\OrderOperations::PAYMENTS[$order->payment_status] ?? $order->payment_status,
            'order_status' => $order->status,
            'order_label' => \App\Support\OrderOperations::STATUSES[$order->status] ?? $order->status,
            'paid_amount' => $snap['paidAmount'],
            'amount_due' => $snap['amountDue'],
            'remaining_seconds' => $snap['remainingSeconds'],
            'is_paid' => $snap['isPaid'],
            'is_cancelled' => $snap['isCancelled'],
            'is_expired' => $snap['isExpired'],
        ])->header('Cache-Control', 'no-store');
    }

    private function owned(Request $request)
    {
        // A receiver name is not proof of ownership, including for imported bills.
        return OrderOperations::forCustomer($request->session()->get('user'));
    }

    public function orders(Request $request)
    {
        $orders = $this->owned($request)->orderByDesc('id')->get();
        $items = DB::table('cart')->whereIn('idbill', $orders->pluck('id'))->get()->groupBy('idbill');

        $account = Account::findOrFail($request->session()->get('user'));

        return view('store.orders', compact('orders', 'items', 'account'));
    }

    public function cancel(Request $request, ?string $id = null)
    {
        $id = $id ?? $request->input('order_id');
        $order = $this->owned($request)->where('id', $id)->first();
        abort_unless($order, 404);
        \App\Support\OrderOperations::transition((int)$id,'cancelled',(int)$order->version,'Khách hàng yêu cầu hủy',true);

        return redirect()->route('orders')->with('success','Đã hủy đơn hàng #'.$id.'.');
    }
}
