<?php
require dirname(__DIR__).'/vendor/autoload.php';$app=require dirname(__DIR__).'/bootstrap/app.php';$app->loadEnvironmentFrom('.env.ui');$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='foodfast_v2_test')throw new RuntimeException('Test source schema required');
$database='foodfast_v2_security_flow_test';
if(in_array('--cleanup',$argv)) {
    DB::statement('DROP DATABASE IF EXISTS foodfast_v2_security_flow_test');
    DB::statement('DROP DATABASE IF EXISTS foodfast_v2_race_test');
    foreach(['account-flow-private.json','account-flow-private-mail.json'] as $file)if(is_file(__DIR__.'/'.$file))unlink(__DIR__.'/'.$file);
    foreach(glob(storage_path('framework/sessions/account-flow/*')) as $file)if(is_file($file))unlink($file);
    if(is_dir(storage_path('framework/sessions/account-flow')))rmdir(storage_path('framework/sessions/account-flow'));
    echo "Dedicated flow/race databases and private artifacts removed.\n";exit;
}
DB::statement('CREATE DATABASE foodfast_v2_security_flow_test');
foreach(DB::select('SHOW TABLES') as $entry) {
    $table=array_values((array)$entry)[0];
    if(!preg_match('/^[a-zA-Z0-9_]+$/',$table))throw new RuntimeException('Unexpected schema name');
    DB::statement("CREATE TABLE $database.`$table` LIKE foodfast_v2_test.`$table`");
}
$config=config('database.connections.mysql');$config['database']=$database;config(['database.connections.flow'=>$config]);$db=DB::connection('flow');
$pass=bin2hex(random_bytes(24));
foreach(['__flow_admin'=>['admin',1],'__flow_inactive_admin'=>['admin',0],'__flow_customer'=>['customer',1]] as $name=>[$role,$enable])$db->table('taikhoan')->insert(['tendangnhap'=>$name,'matkhau'=>Illuminate\Support\Facades\Hash::make($pass),'hoten'=>'Kiểm thử riêng','email'=>'tniw.dev@gmail.com','role'=>$role,'enable'=>$enable]);
file_put_contents(__DIR__.'/account-flow-private.json',json_encode(['password'=>$pass]));
echo "Empty isolated flow schema and random temporary test accounts prepared.\n";
