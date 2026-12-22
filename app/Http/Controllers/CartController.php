<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    private function total(array $cart): int
    {
        return array_sum(array_map(fn ($item) => (int) $item['price'] * (int) $item['quantity'], $cart));
    }

    public function index(Request $request)
    {
        return view('store.cart', ['cart' => $request->session()->get('cart', []), 'account' => Account::find($request->session()->get('user'))]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['masp' => 'nullable|string|max:100', 'soluong' => 'required|integer|min:1|max:999', 'tensp' => 'nullable|string|max:200']);
        $product = isset($data['masp']) ? Product::findOrFail($data['masp']) : Product::where('tensp', $data['tensp'] ?? '')->firstOrFail();
        $cart = $request->session()->get('cart', []);
        $key = (string) $product->masp;
        $quantity = ($cart[$key]['quantity'] ?? 0) + (int) $data['soluong'];
        if ($quantity > 999) {
            return back()->with('error', 'Mỗi món tối đa 999 phần trong giỏ hàng.');
        }
        $cart[$key] = ['id' => $key, 'name' => $product->tensp, 'image' => $product->img1, 'price' => (int) $product->dongiamoi, 'quantity' => $quantity];
        $request->session()->put('cart', $cart);

        return redirect()->route('cart')->with('success', 'Đã thêm món vào giỏ hàng.');
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate(['soluong' => 'required|integer|min:1|max:999']);
        $cart = $request->session()->get('cart', []);
        if (isset($cart[$id])) {
            $cart[$id]['quantity'] = (int) $data['soluong'];
        }
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Đã cập nhật số lượng.');
    }

    public function remove(Request $request, string $id)
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart')->with('success', 'Đã xóa món khỏi giỏ hàng.');
    }

    public function clear(Request $request)
    {
        $request->session()->forget('cart');

        return redirect()->route('cart')->with('success', 'Đã xóa giỏ hàng.');
    }

    public function checkout(Request $request)
    {
        $data = $request->validate(['hoten' => 'required|string|max:200', 'diachi' => 'required|string|max:200', 'dienthoai' => 'required|string|max:50', 'email' => 'required|email|max:100']);
        $cart = $request->session()->get('cart', []);
        if (! $cart) {
            return redirect()->route('cart')->with('error', 'Giỏ hàng đang trống. Hãy chọn món trước khi đặt hàng.');
        }
        $available=Product::whereIn('masp',array_keys($cart))->pluck('masp')->map(fn($id)=>(string)$id)->all();
        if(count($available)!==count($cart))return redirect()->route('cart')->with('error','Một số món trong giỏ không còn trong thực đơn. Hãy xóa các món đó rồi đặt lại.');
        $id = DB::transaction(function () use ($data, $cart, $request) {
            // Legacy bill.total and cart.dongia are thousands of VND; cart.thanhtien is VND.
            $id = DB::table('bill')->insertGetId(['name' => $data['hoten'], 'address' => $data['diachi'], 'tel' => $data['dienthoai'], 'email' => $data['email'], 'total' => $this->total($cart), 'pttt' => 0]);
            foreach ($cart as $item) {
                DB::table('cart')->insert(['tensp' => $item['name'], 'img' => $item['image'], 'dongia' => $item['price'], 'soluong' => $item['quantity'], 'thanhtien' => $item['price'] * $item['quantity'] * 1000, 'idbill' => $id]);
            }
            DB::table('order_accounts')->insert(['bill_id' => $id, 'tendangnhap' => $request->session()->get('user')]);

            return $id;
        });
        $request->session()->forget('cart');

        return redirect()->route('orders')->with('success', 'Đặt hàng thành công. Mã đơn hàng #'.$id.'.');
    }

    private function owned(Request $request)
    {
        $user = $request->session()->get('user');

        // A receiver name is not proof of ownership, including for imported bills.
        return DB::table('bill')->whereIn('id', DB::table('order_accounts')->select('bill_id')->where('tendangnhap', $user));
    }

    public function orders(Request $request)
    {
        $orders = $this->owned($request)->orderByDesc('id')->get();
        $items = DB::table('cart')->whereIn('idbill', $orders->pluck('id'))->get()->groupBy('idbill');

        return view('store.orders', compact('orders', 'items'));
    }

    public function cancel(Request $request, ?string $id = null)
    {
        $id = $id ?? $request->input('order_id');
        $order = $this->owned($request)->where('id', $id)->first();
        abort_unless($order, 404);
        DB::transaction(function () use ($id) {
            DB::table('cart')->where('idbill', $id)->delete();
            DB::table('order_accounts')->where('bill_id', $id)->delete();
            DB::table('bill')->where('id', $id)->delete();
        });

        return redirect()->route('orders')->with('success','Đã hủy đơn hàng #'.$id.'.');
    }
}
