<?php
require dirname(__DIR__).'/vendor/autoload.php';$app=require dirname(__DIR__).'/bootstrap/app.php';
$testing=in_array('--test',$argv);if($testing)$app->loadEnvironmentFrom('.env.menu');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$expected=$testing?'foodfast_v2_menu_test':'foodfast_v2';
if(DB::connection()->getDatabaseName()!==$expected)throw new RuntimeException('Unexpected database; refused');
if(!in_array('--apply',$argv))throw new RuntimeException('Explicit --apply required');
if(!$testing && !glob(storage_path('app/backups/*.ffbackup')))throw new RuntimeException('Encrypted backup required');
$protected=['bill','cart','order_accounts','taikhoan','lienhe','login'];
$snapshot=function()use($protected){$result=[];foreach($protected as $table){$rows=DB::table($table)->get()->map(fn($row)=>json_encode($row))->all();sort($rows);$result[$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$rows))];}return $result;};
$before=$snapshot();$menu=require __DIR__.'/morning-menu.php';
$source='D:/Website/breakfast-shop/resources/images/shop/products.webp';
$upload=realpath(public_path('upload'));$root=realpath(base_path());
if(!$upload || !str_starts_with(strtolower(str_replace('\\','/',$upload)).'/',strtolower(str_replace('\\','/',$root)).'/'))throw new RuntimeException('Upload directory must stay in V2');
$sourceHash=hash_file('sha256',$source);
foreach(['foodfast-morning-source.webp',...array_merge(...array_map(fn($meal)=>array_map(fn($view)=>'foodfast-morning-'.$meal['tile'].'-view'.$view.'.webp',range(1,4)),$menu['meals']))] as $file){$target=$upload.'/'.$file;if(is_file($target)&&hash_file('sha256',$target)!==$sourceHash)throw new RuntimeException('Refused to overwrite differing asset');if(!is_file($target)&&!copy($source,$target))throw new RuntimeException('Asset copy failed');}
$oldIds=DB::table('sanpham1')->pluck('masp')->all();
$archive=['products'=>DB::table('sanpham1')->get(),'categories'=>DB::table('sanpham_nhom')->get()];
$archiveDir=storage_path('app/security');if(!is_dir($archiveDir))mkdir($archiveDir,0700,true);
file_put_contents($archiveDir.'/catalog-before-'.($testing?'test':'live').'-'.date('Ymd-His').'.json',json_encode($archive,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
DB::transaction(function()use($menu){
 DB::table('sanpham1')->lockForUpdate()->get();DB::table('sanpham_nhom')->lockForUpdate()->get();
 DB::table('sanpham1')->delete();DB::table('sanpham_nhom')->delete();
 DB::table('sanpham_nhom')->insert($menu['groups']);
 foreach($menu['meals'] as $meal){$row=['masp'=>$meal['id'],'nhom_id'=>$meal['group'],'tensp'=>$meal['name'],'mota'=>$meal['description'],'dongiacu'=>$meal['price'],'dongiamoi'=>$meal['price'],'enable'=>1,'kichthuoc'=>$meal['portion'],'ngaydang'=>date('Y-m-d'),'nguoidang'=>'FoodFast','ghichu'=>'Ảnh minh họa món ăn. Thành phần và dị ứng cần được cửa hàng xác nhận khi có yêu cầu.'];foreach(range(1,4)as $view)$row['img'.$view]='foodfast-morning-'.$meal['tile'].'-view'.$view.'.webp';DB::table('sanpham1')->insert($row);}
 \App\Support\Audit::record('catalog_replaced','products',null,['count'=>count($menu['meals'])]);
});
$after=$snapshot();if($before!==$after)throw new RuntimeException('Protected data mismatch');
$result=['database'=>$expected,'replaced_product_count'=>count($oldIds),'new_products'=>DB::table('sanpham1')->count(),'new_categories'=>DB::table('sanpham_nhom')->count(),'orders_accounts_contacts_preserved'=>$before===$after,'protected_tables'=>$after,'reference_asset_sha256'=>$sourceHash,'old_images_retained'=>true];
file_put_contents(base_path('docs/morning-menu-'.($testing?'test':'live').'-verification.json'),json_encode($result,JSON_PRETTY_PRINT));
echo json_encode(array_intersect_key($result,array_flip(['database','replaced_product_count','new_products','new_categories','orders_accounts_contacts_preserved']))).PHP_EOL;
