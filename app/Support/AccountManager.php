<?php
namespace App\Support;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountManager
{
    public static function mutate(string $username, array $data = [], bool $delete = false): Account
    {
        return DB::transaction(function () use ($username,$data,$delete) {
            // Every account-management mutation takes the same ordered admin locks.
            $admins=Account::where(fn($q)=>$q->where('role','admin')->orWhere('operational_role','owner'))->orderBy('tendangnhap')->lockForUpdate()->get();
            $account=Account::whereKey($username)->lockForUpdate()->firstOrFail();
            $disables=$delete || (array_key_exists('enable',$data) && !(bool)$data['enable']);
            if (OperationsAccess::role($account)==='owner' && $account->isEnabled() && $disables && $admins->filter(fn($a)=>$a->isEnabled() && OperationsAccess::role($a)==='owner')->count()<=1) {
                throw ValidationException::withMessages(['enable'=>'Không thể khóa hoặc xóa quản trị viên đang hoạt động cuối cùng.']);
            }
            if ($delete) {
                if (DB::table('order_accounts')->where('tendangnhap',$username)->exists()) throw ValidationException::withMessages(['tendangnhap'=>'Tài khoản đang gắn với đơn hàng. Hãy khóa tài khoản để giữ lịch sử đơn.']);
                Audit::record('deleted','accounts',$username);
                DB::table('account_reset_tokens')->where('username',$username)->delete();
                $account->delete();
            } else {
                $invalidate=(array_key_exists('matkhau',$data)) || (isset($data['enable']) && (int)$data['enable']!==(int)$account->enable);
                $account->fill($data);
                if ($invalidate) $account->session_version++;
                if (array_key_exists('matkhau',$data)) $account->password_change_required=false;
                $account->save();
                if ($invalidate) DB::table('account_reset_tokens')->where('username',$username)->delete();
                Audit::record('updated','accounts',$username,['enabled'=>(bool)$account->enable,'password_changed'=>array_key_exists('matkhau',$data),'fields'=>array_values(array_diff(array_keys($data),['matkhau']))]);
            }
            return $account;
        });
    }
}
