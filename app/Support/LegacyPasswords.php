<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LegacyPasswords
{
    public static function upgrade(): void
    {
        DB::transaction(function () {
            foreach (DB::table('taikhoan')->lockForUpdate()->get() as $account) {
                if ((password_get_info($account->matkhau)['algoName'] ?? 'unknown')==='unknown') {
                    DB::table('taikhoan')->where('tendangnhap',$account->tendangnhap)->update(['matkhau'=>Hash::make($account->matkhau),'password_change_required'=>mb_strlen($account->matkhau)<12 || mb_strlen($account->matkhau)>128 || trim($account->matkhau)==='']);
                }
            }
        });
    }
}
