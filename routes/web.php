<?php

use App\Http\Controllers\AccountAddressController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AuthController as Auth;
use App\Http\Controllers\CartController as Cart;
use App\Http\Controllers\StoreController as Store;
use App\Http\Middleware\RequireAccount;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [Store::class, 'home'])->name('home');
// PHP's development server ignores byte ranges, including short video probes.
// Deployed sites serve the same files directly from public/brand.
if (app()->environment('local', 'testing')) {
    Route::get('/banner/{file}', function (string $file) {
        return response()->file(public_path('brand/'.$file), [
            'Content-Type' => str_ends_with($file, '.mp4') ? 'video/mp4' : 'image/webp',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    })->where('file', 'binh-minh-v4(?:(?:-small)?\.mp4|\.webp)')
        ->withoutMiddleware('web')->name('home.banner');
}
Route::get('/thuc-don', [Store::class, 'catalog'])->name('catalog');
Route::get('/mon/{id}', [Store::class, 'detail'])->name('product');
Route::get('/lien-he', [Store::class, 'contact'])->name('contact');
Route::post('/lien-he', [Store::class, 'sendContact'])->middleware('throttle:10,1')->name('contact.send');
Route::get('/chuyen-bep-som', [Store::class, 'news'])->name('news');
Route::get('/chuyen-bep-som/{id}', [Store::class, 'article'])->whereNumber('id')->name('news.article');
Route::get('/tin-tuc', [Store::class, 'news']);
Route::get('/tin-tuc/{id}', [Store::class, 'article'])->whereNumber('id');
Route::get('/gioi-thieu', [Store::class, 'about'])->name('about');
Route::get('/dang-nhap', [Auth::class, 'login'])->name('login');
Route::post('/dang-nhap', [Auth::class, 'authenticate'])->middleware('throttle:account-login')->name('login.submit');
Route::get('/dang-ky', [Auth::class, 'register'])->name('register');
Route::post('/dang-ky', [Auth::class, 'store'])->middleware('throttle:10,1')->name('register.submit');
Route::get('/dang-ky/xac-nhan-email',[\App\Http\Controllers\RegistrationVerificationController::class,'show'])->name('register.verify');
Route::post('/dang-ky/xac-nhan-email',[\App\Http\Controllers\RegistrationVerificationController::class,'verify'])->middleware('throttle:security-sensitive')->name('register.verify.submit');
Route::post('/dang-ky/gui-lai-ma',[\App\Http\Controllers\RegistrationVerificationController::class,'resend'])->middleware('throttle:security-sensitive')->name('register.resend');
Route::post('/dang-xuat', [Auth::class, 'logout'])->name('logout');
Route::get('/quen-mat-khau',[\App\Http\Controllers\PasswordResetController::class,'requestForm'])->name('password.request');
Route::post('/quen-mat-khau',[\App\Http\Controllers\PasswordResetController::class,'send'])->middleware('throttle:security-sensitive')->name('password.email');
Route::get('/dat-lai-mat-khau',[\App\Http\Controllers\PasswordResetController::class,'resetForm'])->name('password.reset');
Route::post('/dat-lai-mat-khau',[\App\Http\Controllers\PasswordResetController::class,'reset'])->middleware('throttle:security-sensitive')->name('password.update');
Route::get('/xac-thuc-hai-buoc',[\App\Http\Controllers\SecurityController::class,'challenge'])->name('two-factor.challenge');
Route::post('/xac-thuc-hai-buoc',[\App\Http\Controllers\SecurityController::class,'verifyChallenge'])->middleware('throttle:security-sensitive')->name('two-factor.verify');
Route::middleware(RequireAccount::class)->group(function () {
    Route::get('/tai-khoan', [AccountProfileController::class, 'show'])->name('account.profile');
    Route::get('/tai-khoan/chinh-sua', [AccountProfileController::class, 'edit'])->name('account.profile.edit');
    Route::post('/tai-khoan', [AccountProfileController::class, 'update'])->name('account.profile.update');
    Route::get('/tai-khoan/anh', [AccountProfileController::class, 'avatar'])->name('account.avatar');
    Route::prefix('tai-khoan/dia-chi')->controller(AccountAddressController::class)->group(function () {
        Route::get('/', 'index')->name('account.addresses');
        Route::post('/', 'store')->name('account.addresses.store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('account.addresses.update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('account.addresses.destroy');
        Route::patch('/{id}/mac-dinh', 'makeDefault')->whereNumber('id')->name('account.addresses.default');
    });
    Route::get('/tai-khoan/bao-mat',[\App\Http\Controllers\SecurityController::class,'index'])->name('account.security');
    Route::post('/tai-khoan/mat-khau',[\App\Http\Controllers\SecurityController::class,'changePassword'])->middleware('throttle:security-sensitive')->name('account.password');
    Route::post('/tai-khoan/phien-dang-nhap',[\App\Http\Controllers\SecurityController::class,'revokeSessions'])->middleware('throttle:security-sensitive')->name('account.sessions');
    Route::post('/tai-khoan/hai-buoc/bat-dau',[\App\Http\Controllers\SecurityController::class,'beginTwoFactor'])->middleware('throttle:security-sensitive')->name('two-factor.begin');
    Route::post('/tai-khoan/hai-buoc/xac-nhan',[\App\Http\Controllers\SecurityController::class,'enableTwoFactor'])->middleware('throttle:security-sensitive')->name('two-factor.enable');
    Route::post('/tai-khoan/hai-buoc/tat',[\App\Http\Controllers\SecurityController::class,'disableTwoFactor'])->middleware('throttle:security-sensitive')->name('two-factor.disable');
    Route::get('/gio-hang', [Cart::class, 'index'])->name('cart');
    Route::post('/gio-hang', [Cart::class, 'add'])->name('cart.add');
    Route::post('/gio-hang/xoa-tat-ca', [Cart::class, 'clear'])->name('cart.clear');
    Route::post('/gio-hang/{id}/so-luong', [Cart::class, 'update'])->name('cart.update');
    Route::post('/gio-hang/{id}/xoa', [Cart::class, 'remove'])->name('cart.remove');
    Route::post('/gio-hang/kiem-tra-ma', [Cart::class, 'preview'])->middleware('throttle:60,1')->name('cart.preview');
    Route::post('/dat-hang', [Cart::class, 'checkout'])->name('checkout');
    Route::get('/don-hang', [Cart::class, 'orders'])->name('orders.legacy');
    Route::get('/tai-khoan/don-hang', [Cart::class, 'orders'])->name('orders');
    Route::get('/don-hang/{id}/thanh-toan', [Cart::class, 'payment'])->whereNumber('id')->name('orders.payment');
    Route::get('/don-hang/{id}/trang-thai-thanh-toan', [Cart::class, 'paymentStatus'])->whereNumber('id')->name('orders.payment-status');
    Route::post('/don-hang/{id}/huy', [Cart::class, 'cancel'])->name('orders.cancel');
});
Route::middleware(RequireAdmin::class)->group(function () {
    Route::get('/quan-tri', function () {
        $nav = \App\Support\OperationsAccess::navigation(\App\Models\Account::find(session('user')));
        return redirect()->route('admin.index',array_key_first($nav));
    })->name('admin');
    Route::get('/quan-tri/orders/new', [\App\Http\Controllers\OperationsController::class,'create'])->name('ops.create');
    Route::post('/quan-tri/orders/new', [\App\Http\Controllers\OperationsController::class,'store'])->name('ops.store');
    Route::get('/quan-tri/orders/{id}/view', [\App\Http\Controllers\OperationsController::class,'show'])->whereNumber('id')->name('ops.order');
    Route::get('/quan-tri/customers/{id}/view', [\App\Http\Controllers\OperationsController::class,'customer'])->name('ops.customer');
    Route::get('/quan-tri/content/preview', [\App\Http\Controllers\OperationsController::class,'preview'])->name('ops.preview');
    Route::get('/quan-tri/content/posts/{id}/preview', [\App\Http\Controllers\OperationsController::class,'postPreview'])->whereNumber('id')->name('ops.post-preview');
    Route::get('/quan-tri/promotions/{id}/edit', [\App\Http\Controllers\OperationsController::class,'promotion'])->name('ops.promotion');
    Route::get('/quan-tri/reports/export', [\App\Http\Controllers\OperationsController::class,'export'])->name('ops.export');
    Route::post('/quan-tri/{section}/save', [\App\Http\Controllers\OperationsController::class,'save'])->name('ops.save');
    Route::post('/quan-tri/{section}/{id}/action', [\App\Http\Controllers\OperationsController::class,'action'])->name('ops.action');
    Route::get('/quan-tri/{section}', [Admin::class, 'index'])->name('admin.index');
    Route::get('/quan-tri/{section}/them', [Admin::class, 'form'])->name('admin.create');
    Route::post('/quan-tri/{section}/them', [Admin::class, 'save'])->name('admin.store');
    Route::get('/quan-tri/{section}/{id}/sua', [Admin::class, 'form'])->name('admin.edit');
    Route::post('/quan-tri/{section}/{id}/sua', [Admin::class, 'save'])->name('admin.update');
    Route::post('/quan-tri/{section}/{id}/xoa', [Admin::class, 'delete'])->name('admin.delete');
});
// Retain existing entry URLs as real Laravel routes. No legacy PHP file is executed.
foreach (['index.php', 'index.html'] as $url) {
    Route::get('/'.$url, [Store::class, 'home']);
}
foreach (['fullsp.php', 'cat.php', 'timkiemsp.php', 'products.html'] as $url) {
    Route::get('/'.$url, [Store::class, 'catalog']);
}
foreach (['chitiet.php', 'chitiet1.php', 'chitiettintuc.php'] as $url) {
    Route::get('/'.$url, [Store::class, 'detail']);
}
foreach (['lienhe.php', 'contact.php', 'contact.html'] as $url) {
    Route::get('/'.$url, [Store::class, 'contact']);
    Route::post('/'.$url, [Store::class, 'sendContact'])->middleware('throttle:10,1');
}
Route::get('/about.html', [Store::class, 'about']);
foreach (['tintuc.php', 'tintuc1.php', 'tintuc2.php', 'tintuc3.php'] as $url) {
    Route::get('/'.$url, [Store::class, 'news']);
}
Route::get('/login.php', [Auth::class, 'login']);
Route::post('/login.php', [Auth::class, 'authenticate'])->middleware('throttle:account-login');
Route::get('/dangki.php', [Auth::class, 'register']);
Route::post('/dangki.php', [Auth::class, 'store'])->middleware('throttle:10,1');
Route::get('/logout.php', fn () => redirect()->route('home'));
Route::middleware(RequireAccount::class)->group(function () {
    Route::get('/cart.php', [Cart::class, 'index']);
    Route::post('/cart.php', [Cart::class, 'add']);
    Route::get('/bill.php', fn () => redirect()->route('cart'));
    Route::post('/bill.php', [Cart::class, 'checkout']);
    Route::get('/xemdonhang_dadat.php', [Cart::class, 'orders']);
    Route::post('/huy_don_hang.php', [Cart::class, 'cancel']);
});
Route::middleware(RequireAdmin::class)->group(function () {
    $lists = ['sanpham.php' => 'products', 'sanpham_nhom.php' => 'categories', 'taikhoan.php' => 'accounts', 'lienhe1.php' => 'contacts', 'bill_admin.php' => 'orders', 'cart_admin.php' => 'items'];
    foreach ($lists as $url => $section) {
        Route::get('/'.$url, fn (Request $r) => (new Admin)->index($r, $section));
    }
    foreach (['formsanpham.php' => 'products', 'formsanpham_nhom.php' => 'categories', 'form.php' => 'accounts'] as $url => $section) {
        Route::get('/'.$url, fn (Request $r) => (new Admin)->form($r, $section));
        Route::post('/'.$url, fn (Request $r) => (new Admin)->save($r, $section));
    }
    foreach (['suasanpham.php' => ['products', 'masp'], 'suasanpham_nhom.php' => ['categories', 'id'], 'suataikhoan.php' => ['accounts', 'tendangnhap']] as $url => $entry) {
        Route::get('/'.$url, fn (Request $r) => (new Admin)->form($r, $entry[0], $r->query($entry[1], $r->query('id'))));
        Route::post('/'.$url, fn (Request $r) => (new Admin)->save($r, $entry[0], $r->query($entry[1], $r->query('id'))));
    }
    foreach (['xoasanpham.php' => 'products', 'xoasanpham_nhom.php' => 'categories', 'xoabill.php' => 'orders', 'xoacart.php' => 'items', 'xoalienhe.php' => 'contacts', 'xoaform.php' => 'accounts'] as $url => $section) {
        Route::get('/'.$url,fn () => redirect()->route('admin.index',$section)->with('error','Hãy dùng nút Xóa và xác nhận trên danh sách.'));
    }
});

// Unsupported methods are authorized before returning 405; never mutate via GET.
foreach (\App\Http\Middleware\ProtectAdminPaths::LEGACY as $url) {
    $supported = [];
    foreach (Route::getRoutes() as $route) {
        if ($route->uri() === $url) $supported = array_merge($supported, $route->methods());
    }
    Route::match(array_values(array_diff(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $supported)), '/'.$url, fn () => abort(405))->middleware(RequireAdmin::class);
}
Route::any('/quan-tri/{path?}', fn () => abort(405))->where('path', '.*')->middleware(RequireAdmin::class);
