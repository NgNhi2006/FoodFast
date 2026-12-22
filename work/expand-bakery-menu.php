<?php
require dirname(__DIR__).'/vendor/autoload.php';$app=require dirname(__DIR__).'/bootstrap/app.php';$testing=in_array('--test',$argv);if($testing)$app->loadEnvironmentFrom('.env.menu');$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$expected=$testing?'foodfast_v2_menu_test':'foodfast_v2';if(DB::connection()->getDatabaseName()!==$expected||!in_array('--apply',$argv))throw new RuntimeException('Expected V2 database and explicit --apply');
$menu=require __DIR__.'/bakery-menu.php';$existing=DB::table('sanpham1')->pluck('masp')->sort()->values()->all();$expectedOld=array_map(fn($i)=>sprintf('FF-MORNING-%02d',$i),range(1,6));if($existing!==$expectedOld)throw new RuntimeException('Catalog changed from expected six-meal baseline; refused overwrite');
$protected=['bill','cart','order_accounts','taikhoan','lienhe','login'];$snapshot=function()use($protected){$out=[];foreach($protected as $table){$rows=DB::table($table)->get()->map(fn($row)=>json_encode($row))->all();sort($rows);$out[$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$rows))];}return $out;};$before=$snapshot();
file_put_contents(storage_path('app/security/bakery-catalog-before-'.($testing?'test':'live').'.json'),json_encode(['products'=>DB::table('sanpham1')->get(),'groups'=>DB::table('sanpham_nhom')->get()],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
DB::transaction(function()use($menu){
 foreach($menu['groups']as $group)DB::table('sanpham_nhom')->updateOrInsert(['id'=>$group['id']],$group);
 foreach($menu['meals']as $meal){
  if(!isset($meal['set'])){DB::table('sanpham1')->where('masp',$meal['id'])->update(['nhom_id'=>$meal['group']]);continue;}
  $row=['masp'=>$meal['id'],'nhom_id'=>$meal['group'],'tensp'=>$meal['name'],'mota'=>$meal['description'],'dongiacu'=>$meal['price'],'dongiamoi'=>$meal['price'],'enable'=>1,'kichthuoc'=>$meal['portion'],'ngaydang'=>date('Y-m-d'),'nguoidang'=>'FoodFast','ghichu'=>'Ảnh minh họa món ăn. Thành phần và dị ứng cần được cửa hàng xác nhận khi có yêu cầu.'];
  foreach(range(1,4)as $view){$file='foodfast-bakery-'.$meal['set'].'-'.$meal['tile'].'-view'.$view.'.webp';if(!is_file(public_path('upload/'.$file)))throw new RuntimeException('Meal image is missing');$row['img'.$view]=$file;}
  DB::table('sanpham1')->insert($row);
 }
 \App\Support\Audit::record('catalog_expanded','products',null,['count'=>24]);
});
$after=$snapshot();if($before!==$after)throw new RuntimeException('Protected data mismatch');
$report=['database'=>$expected,'previous_meals'=>6,'added_meals'=>18,'total_meals'=>DB::table('sanpham1')->count(),'types'=>DB::table('sanpham_nhom')->count(),'protected_data_preserved'=>true,'protected_tables'=>$after,'prices'=>DB::table('sanpham1')->select('masp','tensp','nhom_id','dongiamoi')->orderBy('masp')->get()];file_put_contents(base_path('docs/bakery-menu-'.($testing?'test':'live').'-verification.json'),json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode(array_intersect_key($report,array_flip(['database','added_meals','total_meals','types','protected_data_preserved']))).PHP_EOL;
