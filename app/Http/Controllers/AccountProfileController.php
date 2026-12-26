<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\OrderOperations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    public function show(Request $request): View
    {
        $account = Account::findOrFail($request->session()->get('user'));
        $latestOrder = OrderOperations::forCustomer($account->getKey())
            ->latest('id')->first(['id', 'created_at', 'status', 'payment_status', 'total']);
        $latestItems = $latestOrder
            ? DB::table('cart')->where('idbill', $latestOrder->id)->orderBy('id')->get(['tensp', 'soluong'])
            : collect();

        return view('auth.profile', compact('account', 'latestOrder', 'latestItems'));
    }

    public function edit(Request $request): View
    {
        return view('auth.profile-edit', ['account' => Account::findOrFail($request->session()->get('user'))]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (is_string($request->input('hoten'))) {
            $request->merge(['hoten' => Str::trim($request->input('hoten'))]);
        }

        $data = $request->validate([
            'hoten' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9](?:[ .-]?[0-9]){8,14}$/D'],
            'default_address' => ['nullable', 'string', 'max:200'],
        ], [
            'phone.regex' => 'Nhập số điện thoại từ 9 đến 15 chữ số. Có thể thêm mã quốc gia.',
        ], [
            'hoten' => 'họ và tên',
            'phone' => 'số điện thoại',
            'default_address' => 'địa chỉ mặc định',
        ]);

        $account = Account::findOrFail($request->session()->get('user'));
        $account->hoten = $data['hoten'];
        $account->phone = isset($data['phone']) ? str_replace([' ', '.', '-'], '', $data['phone']) : null;
        $account->default_address = $data['default_address'] ?? null;
        $account->save();

        return redirect()->route('account.profile')->with('success', 'Đã lưu thông tin tài khoản.');
    }
}
