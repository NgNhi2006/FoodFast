<?php

namespace App\Http\Middleware;

use App\Models\Account;
use Closure;
use Illuminate\Http\Request;

class RequireAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $account = Account::find($request->session()->get('user'));
        if (! $account || !$account->isEnabled()) {
            $request->session()->forget('user');
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }
        abort_unless($account->isAdmin(), 403);
        $section = $request->segment(2);
        if ($request->segment(1) !== 'quan-tri') {
            $section = match ($request->path()) {
                'sanpham.php','formsanpham.php','suasanpham.php','xoasanpham.php'=>'products',
                'sanpham_nhom.php','formsanpham_nhom.php','suasanpham_nhom.php','xoasanpham_nhom.php'=>'categories',
                'taikhoan.php','form.php','suataikhoan.php','xoaform.php'=>'accounts',
                'lienhe1.php','xoalienhe.php'=>'contacts',default=>'orders',
            };
        }
        if ($section) {
            $section = $section === 'items' ? 'orders' : $section;
            if($request->input('action')==='payment') $section='payments';
            $ability = \App\Support\OperationsAccess::ability($request,$section);
            abort_unless(\App\Support\OperationsAccess::allows($account,$section,$ability),403);
        }
        return $next($request);
    }
}
