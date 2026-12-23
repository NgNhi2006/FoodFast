<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$session=$app['session']->driver();$session->start();$session->put('user','preview-cart');
$request=Illuminate\Http\Request::create('http://127.0.0.1:8012/gio-hang');$request->setLaravelSession($session);$app->instance('request',$request);$app['url']->forceRootUrl('http://127.0.0.1:8012');
$request->setRouteResolver(fn()=>$app['router']->getRoutes()->match($request));
$cart=[];foreach(['FF-MORNING-01'=>2,'FF-MORNING-02'=>1,'FF-MORNING-19'=>1] as $id=>$quantity){$p=App\Models\Product::findOrFail($id);$cart[$id]=['id'=>$id,'name'=>$p->tensp,'image'=>$p->img1,'price'=>(int)$p->dongiamoi,'quantity'=>$quantity];}
if(in_array('--empty',$argv))$cart=[];
$session->put('cart',$cart);$account=new App\Models\Account(['hoten'=>'Khách xem thử','email'=>'']);
$app['view']->share('errors',new Illuminate\Support\ViewErrorBag());
file_put_contents(__DIR__.'/cart-preview.html',view('store.cart',compact('cart','account'))->render());
