<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->loadEnvironmentFrom('.env.ui');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
if(DB::connection()->getDatabaseName()!=='foodfast_v2_test')throw new RuntimeException('Test database required');
$file=__DIR__.'/reset-live-private-account.json';
$name='__reset_live_20261221';
if(in_array('--cleanup',$argv)) {
    DB::table('account_reset_tokens')->where('username',$name)->delete();
    DB::table('admin_audit_logs')->where('record_id',$name)->delete();
    DB::table('taikhoan')->where('tendangnhap',$name)->delete();
    Illuminate\Support\Facades\RateLimiter::clear('reset:'.hash('sha256',mb_strtolower($name)));
    foreach(glob(storage_path('framework/sessions/*')) as $sessionFile) {
        if(is_file($sessionFile) && str_contains(file_get_contents($sessionFile),$name)) unlink($sessionFile);
    }
    foreach([$file,__DIR__.'/reset-live-private-link.json'] as $path)if(is_file($path))unlink($path);
    $sessionDir=storage_path('framework/sessions/reset-email-test');
    foreach(glob($sessionDir.'/*') as $sessionFile)if(is_file($sessionFile))unlink($sessionFile);
    if(is_dir($sessionDir))rmdir($sessionDir);
    echo "Test account, tokens, audit entries and private test artifacts removed.\n";exit;
}
if(DB::table('taikhoan')->where('tendangnhap',$name)->exists() || is_file($file))throw new RuntimeException('Fixture already exists; refused overwrite');
$old=bin2hex(random_bytes(20));$new=bin2hex(random_bytes(20));
DB::table('taikhoan')->insert(['tendangnhap'=>$name,'matkhau'=>Hash::make($old),'hoten'=>'Kiểm thử khôi phục mật khẩu','email'=>'tniw.dev@gmail.com','enable'=>1,'role'=>'customer']);
file_put_contents($file,json_encode(['username'=>$name,'oldPassword'=>$old,'newPassword'=>$new]));
echo "Isolated test account ready. No live account modified.\n";
