<?php

namespace App\Http\Middleware;

use App\Models\Account;
use Closure;
use Illuminate\Http\Request;

class RequireAccount
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('user') || ! Account::find($request->session()->get('user'))?->isEnabled()) {
            $request->session()->forget('user');

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Vui lòng đăng nhập để thêm món vào giỏ hàng.'], 401);
            }

            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        return $next($request);
    }
}
