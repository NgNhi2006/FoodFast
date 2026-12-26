<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DeliveryAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountAddressController extends Controller
{
    public function index(Request $request)
    {
        $account = Account::findOrFail($request->session()->get('user'));
        $addresses = DeliveryAddress::forAccount($account->getKey())->get();

        return view('auth.addresses', compact('account', 'addresses'));
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, int $id)
    {
        return $this->save($request, $id);
    }

    private function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'recipient' => 'required|string|max:100',
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9](?:[ .-]?[0-9]){8,14}$/D'],
            'detail' => 'required|string|max:200',
            'area' => 'nullable|string|max:200',
            'label' => 'required|in:home,office,other',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
        ], ['phone.regex' => 'Số điện thoại cần có từ 9 đến 15 chữ số.'], [
            'recipient' => 'tên người nhận', 'detail' => 'địa chỉ cụ thể', 'phone' => 'số điện thoại', 'area' => 'khu vực',
        ]);
        $data['phone'] = str_replace([' ', '.', '-'], '', $data['phone']);
        $address = DB::transaction(function () use ($request, $data, $id) {
            $owner = Account::lockForUpdate()->findOrFail($request->session()->get('user'));
            $book = DeliveryAddress::forAccount($owner->getKey());
            $row = $id ? $book->findOrFail($id) : new DeliveryAddress();
            $row->account_id = $owner->getKey();
            $row->fill($data);
            if (mb_strlen($row->full_address) > 200) {
                throw ValidationException::withMessages(['detail' => 'Địa chỉ gồm cả khu vực tối đa 200 ký tự.']);
            }
            if ($row->is_default || $request->boolean('is_default') || !$book->exists()) {
                DeliveryAddress::selectDefault($owner, $row);
            } else {
                $row->save();
            }

            return $row;
        });

        return ($request->input('return_to') === 'cart'
            ? redirect()->route('cart', ['address' => $address->id])
            : redirect()->route('account.addresses'))->with('success', 'Đã lưu địa chỉ giao hàng.');
    }

    public function makeDefault(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $owner = Account::lockForUpdate()->findOrFail($request->session()->get('user'));
            DeliveryAddress::selectDefault($owner, DeliveryAddress::forAccount($owner->getKey())->findOrFail($id));
        });

        return back()->with('success', 'Đã đổi địa chỉ mặc định.');
    }

    public function destroy(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $owner = Account::lockForUpdate()->findOrFail($request->session()->get('user'));
            $row = DeliveryAddress::forAccount($owner->getKey())->findOrFail($id);
            $row->delete();
            if ($row->is_default) {
                DeliveryAddress::selectDefault($owner, DeliveryAddress::forAccount($owner->getKey())->first());
            }
        });

        return back()->with('success', 'Đã xóa địa chỉ.');
    }
}
