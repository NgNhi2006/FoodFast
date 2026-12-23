<?php
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$session=$app['session']->driver();$session->start();$session->put('user','preview-admin');$request=Illuminate\Http\Request::create('http://127.0.0.1:8012/quan-tri/products');$request->setLaravelSession($session);$app->instance('request',$request);$app['url']->forceRootUrl('http://127.0.0.1:8012');$request->setRouteResolver(fn()=>$app['router']->getRoutes()->match($request));
$app['view']->share('errors',new Illuminate\Support\ViewErrorBag());
file_put_contents(__DIR__.'/admin-type-preview.html',(new App\Http\Controllers\AdminController)->index($request,'products')->render());
