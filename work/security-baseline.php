<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if(DB::connection()->getDatabaseName()!=='foodfast_v2')throw new RuntimeException('V2 only');
$snapshot=[];
foreach(['bill','cart','lienhe','login','sanpham','sanpham1','sanpham_nhom','taikhoan','order_accounts'] as $table){
 $rows=DB::table($table)->get()->map(function($r)use($table){$a=(array)$r;if($table==='taikhoan')$a=array_intersect_key($a,array_flip(['tendangnhap','hoten','email','enable','role']));return json_encode($a,JSON_UNESCAPED_UNICODE);})->all();sort($rows);
 $snapshot[$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$rows))];
}
$dir=storage_path('app/security');if(!is_dir($dir))mkdir($dir,0700,true);$file=$dir.'/baseline.json';
if(in_array('--verify',$argv)){$result=['business_data_preserved'=>json_decode(file_get_contents($file),true)===$snapshot,'tables'=>$snapshot];file_put_contents(base_path('docs/security-data-verification.json'),json_encode($result,JSON_PRETTY_PRINT));echo json_encode(['business_data_preserved'=>$result['business_data_preserved']]);exit($result['business_data_preserved']?0:1);}
if(file_exists($file))exit("Baseline exists; refused overwrite.\n");file_put_contents($file,json_encode($snapshot,JSON_PRETTY_PRINT));echo "V2 security baseline saved; no passwords output.\n";
