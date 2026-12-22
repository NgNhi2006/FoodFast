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
        return $next($request);
    }
}
