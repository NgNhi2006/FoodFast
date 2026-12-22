<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ProtectAdminPaths
{
    public const LEGACY = ['sanpham.php', 'sanpham_nhom.php', 'taikhoan.php', 'lienhe1.php', 'bill_admin.php', 'cart_admin.php', 'formsanpham.php', 'formsanpham_nhom.php', 'form.php', 'suasanpham.php', 'suasanpham_nhom.php', 'suataikhoan.php', 'xoasanpham.php', 'xoasanpham_nhom.php', 'xoabill.php', 'xoacart.php', 'xoalienhe.php', 'xoaform.php'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is('quan-tri', 'quan-tri/*') || in_array($request->path(), self::LEGACY, true)) {
            return app(RequireAdmin::class)->handle($request, $next);
        }
        return $next($request);
    }
}
