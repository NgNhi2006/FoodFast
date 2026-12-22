<?php
$root=dirname(__DIR__);$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);if($path!=='/'&&is_file($root.'/public'.$path))return false;
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->loadEnvironmentFrom('.env.menu');
$app->booted(function(){if(config('database.connections.mysql.database')!=='foodfast_v2_menu_test')throw new RuntimeException('Dedicated menu test DB required');$dir=storage_path('framework/sessions/menu-test');if(!is_dir($dir))mkdir($dir,0700,true);config(['session.files'=>$dir,'session.cookie'=>'foodfast_menu_test_session']);});
$app->handleRequest(Illuminate\Http\Request::capture());
