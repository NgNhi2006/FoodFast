<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped('foodfast.categories', fn () => Category::orderBy('id')->get());
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\RateLimiter::for('account-login', fn (\Illuminate\Http\Request $request) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by('login-name:'.hash('sha256',mb_strtolower((string)$request->input('tendangnhap','')))),
            \Illuminate\Cache\RateLimiting\Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('security-sensitive', function (\Illuminate\Http\Request $request) {
            $actor=$request->session()->get('user') ?? $request->session()->get('pending_login.username') ?? $request->ip();
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by(($request->route()?->getName() ?? $request->path()).'|'.$actor);
        });
        $connection = config('database.default');
        $database = config("database.connections.$connection.database");
        if ($connection !== 'mysql' || ! preg_match('/^foodfast_v2(?:_[a-z0-9_]+)?$/', (string) $database)
            || config("database.connections.$connection.host") !== '127.0.0.1'
            || (int) config("database.connections.$connection.port") !== 3307
            || config("database.connections.$connection.url")) {
            throw new \RuntimeException('FoodFast V2 requires its isolated foodfast_v2 database on 127.0.0.1:3307.');
        }
        $actual = \Illuminate\Support\Facades\DB::selectOne('SELECT @@datadir AS directory');
        $normalize = fn ($path) => strtolower(rtrim(str_replace('\\', '/', realpath($path) ?: $path), '/'));
        if ($normalize($actual->directory) !== $normalize(base_path('storage/app/mysql'))) {
            throw new \RuntimeException('FoodFast V2 database server must use this project storage/app/mysql directory.');
        }
        View::composer('*', function ($view) {
            $allCategories=app('foodfast.categories');
            $admin=request()->is('quan-tri','quan-tri/*') || in_array(request()->path(),\App\Http\Middleware\ProtectAdminPaths::LEGACY,true);
            $view->with('categories', $admin ? $allCategories : $allCategories->where('visible',true)->sortBy('sort_order'));
            // The order board may render hundreds of partials in one HTTP request.
            $user = request()->hasSession() ? session('user') : null;
            $accountKey = 'foodfast.view.account.'.(string) $user;
            if ($user && ! request()->attributes->has($accountKey)) {
                request()->attributes->set($accountKey, \App\Models\Account::find($user));
            }
            $view->with('currentAccount', $user ? request()->attributes->get($accountKey) : null);
            // Partials share the request's values; avoid two extra queries for every card/icon.
            $contentKey=request()->attributes->get('content_preview')?'content_draft':'content';
            foreach(['shopContent'=>$contentKey,'shopOperations'=>'operations'] as $variable=>$key) {
                $cacheKey='shop_view_'.$key;
                if(!request()->attributes->has($cacheKey)) request()->attributes->set($cacheKey,\App\Support\ShopSettings::get($key));
                $view->with($variable,request()->attributes->get($cacheKey));
            }
        });
    }
}
