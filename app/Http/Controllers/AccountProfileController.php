<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DeliveryAddress;
use App\Support\OrderOperations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
        return $this->show($request);
    }

    public function avatar(Request $request)
    {
        $path = Account::findOrFail($request->session()->get('user'))->avatar_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request): RedirectResponse
    {
        if (is_string($request->input('hoten'))) {
            $request->merge(['hoten' => Str::trim($request->input('hoten'))]);
        }

        $data = $request->validate([
            'hoten' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9](?:[ .-]?[0-9]){8,14}$/D'],
            'gender' => ['nullable', 'in:male,female,other'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png', 'max:1024', 'dimensions:max_width=4096,max_height=4096'],
            'remove_avatar' => ['nullable', 'boolean'],
            'default_address' => ['nullable', 'string', 'max:200'],
        ], [
            'phone.regex' => 'Nhập số điện thoại từ 9 đến 15 chữ số. Có thể thêm mã quốc gia.',
        ], [
            'gender' => 'giới tính',
            'birth_date' => 'ngày sinh',
            'avatar' => 'ảnh đại diện',
            'hoten' => 'họ và tên',
            'phone' => 'số điện thoại',
            'default_address' => 'địa chỉ mặc định',
        ]);

        $disk = Storage::disk('local');
        $newPath = $request->file('avatar')?->store('avatars', 'local');
        if ($newPath === false) {
            throw ValidationException::withMessages(['avatar' => 'Không lưu được ảnh. Hãy chọn lại ảnh.']);
        }

        try {
            $obsolete = DB::transaction(function () use ($request, $data, $newPath) {
                $account = Account::lockForUpdate()->findOrFail($request->session()->get('user'));
                $previous = $account->avatar_path;
                $account->hoten = $data['hoten'];
                $account->phone = isset($data['phone']) ? str_replace([' ', '.', '-'], '', $data['phone']) : null;
                foreach (['gender', 'birth_date'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $account->$field = $data[$field];
                    }
                }
                if ($newPath || $request->boolean('remove_avatar')) {
                    $account->avatar_path = $newPath;
                }
                $account->save();
                if (array_key_exists('default_address', $data)) {
                    DeliveryAddress::syncLegacyDefault($account, $data['default_address']);
                }

                return $previous !== $account->avatar_path ? $previous : null;
            });
        } catch (\Throwable $e) {
            if ($newPath) {
                $disk->delete($newPath);
            }
            throw $e;
        }
        if ($obsolete) {
            $disk->delete($obsolete);
        }

        return redirect()->route('account.profile')->with('success', 'Đã lưu thông tin tài khoản.');
    }
}
