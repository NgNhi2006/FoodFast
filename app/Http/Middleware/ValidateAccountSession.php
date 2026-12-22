<?php
namespace App\Http\Middleware;
use App\Models\Account;
use Closure;
use Illuminate\Http\Request;

class ValidateAccountSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->session()->has('user')) {
            $account=Account::find($request->session()->get('user'));
            if (!$account || !$account->isEnabled() || (int)$request->session()->get('auth_version',0)!==(int)$account->session_version) {
                $request->session()->invalidate();$request->session()->regenerateToken();
                return redirect()->route('login')->with('error','Phiên đăng nhập đã hết hiệu lực hoặc tài khoản đã bị khóa. Vui lòng đăng nhập lại.');
            }
            $adminPath=$request->is('quan-tri','quan-tri/*') || in_array($request->path(),ProtectAdminPaths::LEGACY,true);
            if ($adminPath && !$account->isAdmin()) abort(403);
            if ($account->password_change_required && !$request->is('tai-khoan/bao-mat','tai-khoan/mat-khau','dang-xuat')) {
                return redirect()->route('account.security')->with('error','Vui lòng đổi mật khẩu theo yêu cầu mới trước khi tiếp tục.');
            }
        }
        return $next($request);
    }
}
