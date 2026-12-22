<?php
require dirname(__DIR__).'/vendor/autoload.php';$app=require dirname(__DIR__).'/bootstrap/app.php';$app->loadEnvironmentFrom('.env.ui');$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='foodfast_v2_test')throw new RuntimeException('Test schema source required');
if(in_array('--cleanup',$argv)){DB::statement('DROP DATABASE IF EXISTS foodfast_v2_menu_test');if(is_file(__DIR__.'/menu-private.json'))unlink(__DIR__.'/menu-private.json');$dir=storage_path('framework/sessions/menu-test');foreach(glob($dir.'/*') as $file)if(is_file($file))unlink($file);if(is_dir($dir))rmdir($dir);echo "Menu test DB, account secrets and isolated sessions removed.\n";exit;}
DB::statement('CREATE DATABASE foodfast_v2_menu_test');
foreach(DB::select('SHOW TABLES') as $entry){$table=array_values((array)$entry)[0];if(!preg_match('/^[a-zA-Z0-9_]+$/',$table))throw new RuntimeException('Unexpected table');DB::statement("CREATE TABLE foodfast_v2_menu_test.`$table` LIKE foodfast_v2_test.`$table`");}
foreach(['sanpham1','sanpham_nhom'] as $table)DB::statement("INSERT INTO foodfast_v2_menu_test.`$table` SELECT * FROM foodfast_v2_test.`$table`");
$config=config('database.connections.mysql');$config['database']='foodfast_v2_menu_test';config(['database.connections.menu'=>$config]);$db=DB::connection('menu');$pass=bin2hex(random_bytes(24));
foreach(['__menu_admin'=>'admin','__menu_customer'=>'customer'] as $user=>$role)$db->table('taikhoan')->insert(['tendangnhap'=>$user,'matkhau'=>Illuminate\Support\Facades\Hash::make($pass),'role'=>$role,'enable'=>1,'email'=>'menu-test@example.test']);
$db->table('bill')->insert(['id'=>99999,'name'=>'Lịch sử kiểm thử','address'=>'Địa chỉ thử','tel'=>'0900000000','email'=>'menu-test@example.test','total'=>41,'pttt'=>0]);
$db->table('cart')->insert(['tensp'=>'Món cũ giữ lịch sử','img'=>'a1.jpg','dongia'=>41,'soluong'=>1,'thanhtien'=>41000,'idbill'=>99999]);
file_put_contents(__DIR__.'/menu-private.json',json_encode(['password'=>$pass]));echo "Dedicated menu test schema and history fixture ready.\n";
