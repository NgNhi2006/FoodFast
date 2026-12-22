<?php
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->loadEnvironmentFrom('.env.race');$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;use Symfony\Component\Process\Process;
if(DB::connection()->getDatabaseName()!=='foodfast_v2_race_test')throw new RuntimeException('Race test DB required');
if(($argv[1]??'')==='--worker'){
 try{App\Support\AccountManager::mutate($argv[2],['enable'=>0]);echo 'changed';exit(0);}catch(Illuminate\Validation\ValidationException $e){echo 'blocked-last-admin';exit(2);}
}
foreach(['__race_a','__race_b'] as $name)DB::table('taikhoan')->insert(['tendangnhap'=>$name,'matkhau'=>password_hash(bin2hex(random_bytes(20)),PASSWORD_ARGON2ID),'enable'=>1,'role'=>'admin']);
$runs=[];
for($i=0;$i<3;$i++){
 DB::table('taikhoan')->whereIn('tendangnhap',['__race_a','__race_b'])->update(['enable'=>1]);
 $processes=[];foreach(['__race_a','__race_b'] as $name){$p=new Process([PHP_BINARY,__FILE__,'--worker',$name],base_path());$p->start();$processes[]=$p;}
 $codes=[];foreach($processes as $p){$p->wait();$codes[]=$p->getExitCode();}
 sort($codes);$active=DB::table('taikhoan')->where('role','admin')->where('enable',1)->count();
 if($codes!==[0,2]||$active!==1)throw new RuntimeException('Concurrent last-admin protection failed.');
 $runs[]=['workers'=>2,'exit_codes'=>$codes,'active_admins'=>$active];
}
file_put_contents(base_path('docs/security-concurrency.json'),json_encode(['database'=>'foodfast_v2_race_test','runs'=>$runs,'passed'=>true],JSON_PRETTY_PRINT));echo "3 concurrent attempts passed; exactly one active admin retained each time.\n";
