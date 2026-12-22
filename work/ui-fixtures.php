<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->loadEnvironmentFrom('.env.ui');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if (DB::connection()->getDatabaseName() !== 'foodfast_v2_test') throw new RuntimeException('Test database required.');
$path = __DIR__.'/ui-credentials.json';
if (in_array('--cleanup', $argv)) {
    DB::table('registration_verifications')->whereIn('username',['__ui_admin','__ui_customer','__ui_register','__ui_managed'])->delete();
    $ids=DB::table('bill')->where('email','ui-foodfast@example.test')->pluck('id');
    DB::table('cart')->whereIn('idbill',$ids)->delete();
    DB::table('order_accounts')->whereIn('bill_id',$ids)->delete();
    DB::table('bill')->whereIn('id',$ids)->delete();
    DB::table('lienhe')->where('email','ui-foodfast@example.test')->delete();
    DB::table('sanpham1')->where('masp','__UI_MEAL')->delete();
    DB::table('sanpham_nhom')->where('id',987653)->delete();
    DB::table('taikhoan')->whereIn('tendangnhap',['__ui_admin','__ui_customer','__ui_register','__ui_managed'])->delete();
    DB::table('account_reset_tokens')->whereIn('username',['__ui_admin','__ui_customer','__ui_register','__ui_managed'])->delete();
    DB::table('admin_audit_logs')->where(function($q){$q->where('actor','like','\_\_ui\_%')->orWhere('record_id','like','\_\_ui\_%')->orWhere('record_id','__UI_MEAL');})->delete();
    if(file_exists($path)) unlink($path);
    $manifest=__DIR__.'/ui-uploads.json';
    if(file_exists($manifest)) {
        $before=json_decode(file_get_contents($manifest),true);
        foreach(glob(public_path('upload/*')) as $file) if(is_file($file)&&!in_array(basename($file),$before,true)) unlink($file);
        unlink($manifest);
    }
    echo "Only UI test fixtures removed from foodfast_v2_test.\n"; exit;
}
if(file_exists($path)) exit("Fixtures already exist.\n");
$password=bin2hex(random_bytes(24));
foreach(['__ui_admin'=>'admin','__ui_customer'=>'customer'] as $name=>$role) {
    DB::table('taikhoan')->insert(['tendangnhap'=>$name,'matkhau'=>password_hash($password,PASSWORD_BCRYPT),'hoten'=>'Kiểm thử giao diện','email'=>'ui-foodfast@example.test','enable'=>1,'role'=>$role]);
}
file_put_contents($path,json_encode(['password'=>$password]));
file_put_contents(__DIR__.'/ui-uploads.json',json_encode(array_map('basename',glob(public_path('upload/*')))));
echo "Random temporary UI accounts ready in foodfast_v2_test.\n";
