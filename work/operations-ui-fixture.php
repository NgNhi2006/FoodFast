<?php
// Browser-only fixtures: this script refuses the live database and never sends mail.
require __DIR__.'/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__),'.env.ui')->load();
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Support\OrderOperations as Orders;
if(DB::connection()->getDatabaseName()!=='foodfast_v2_test') throw new RuntimeException('Test database required.');
$session=$app['session']->driver();$session->start();$session->put('user','__ops_ui_owner');
$request=Illuminate\Http\Request::create('/');$request->setLaravelSession($session);$app->instance('request',$request);
DB::transaction(function(){
    $ids=DB::table('bill')->where(fn($q)=>$q->where('request_key','like','ops-ui-%')->orWhere('email','operations-ui@example.test'))->pluck('id');
    foreach(['cart'=>'idbill','order_events'=>'bill_id','order_payments'=>'bill_id','order_accounts'=>'bill_id'] as $table=>$field) DB::table($table)->whereIn($field,$ids)->delete();
    DB::table('bill')->whereIn('id',$ids)->delete();
    DB::table('stock_movements')->where('product_id','OPS-UI-MEAL')->delete();
    DB::table('sanpham1')->where('masp','OPS-UI-MEAL')->delete();
    DB::table('lienhe')->where('email','operations-ui@example.test')->delete();
    DB::table('taikhoan')->where('tendangnhap','__ops_ui_owner')->delete();
    DB::table('admin_audit_logs')->where('actor','__ops_ui_owner')->delete();
});
if(in_array('--cleanup',$argv)){echo "UI fixtures removed from test database.\n";exit;}
DB::table('taikhoan')->insert(['tendangnhap'=>'__ops_ui_owner','matkhau'=>Hash::make('UI-operations-2026!'),'hoten'=>'Chủ quán kiểm thử','email'=>'operations-ui@example.test','enable'=>1,'role'=>'admin','session_version'=>1,'password_change_required'=>0]);
DB::table('sanpham1')->insert(['masp'=>'OPS-UI-MEAL','nhom_id'=>3242,'tensp'=>'Bánh mì ca sáng (kiểm thử)','dongiacu'=>40,'dongiamoi'=>40,'img1'=>'a1.jpg','enable'=>1,'stock'=>50]);
$states=['pending','pending','confirmed','preparing','ready','delivering','completed','cancelled'];
foreach($states as $i=>$state){
    $id=Orders::create(['name'=>'Khách kiểm thử '.($i+1),'address'=>'Địa chỉ kiểm thử','tel'=>'0900000000','email'=>'operations-ui@example.test','customer_note'=>$i===3?'Ít cay. Gói riêng nước sốt.':null],['OPS-UI-MEAL'=>2], 'ops-ui-'.($i+1),'__ops_ui_owner');
    if($state==='cancelled') Orders::transition($id,'cancelled',1,'Khách đổi lịch nhận');
    else foreach(['confirmed','preparing','ready','delivering','completed'] as $j=>$next){if($state==='pending')break;Orders::transition($id,$next,$j+1);if($state===$next)break;}
    if($state==='completed') Orders::payment($id,80000,'ops-ui-payment-'.$i,'UI-CASH','Chứng từ kiểm thử');
}
DB::table('lienhe')->insert(['hoten'=>'Khách cần hỗ trợ (kiểm thử)','sdt'=>900000000,'email'=>'operations-ui@example.test','noidung'=>'Tôi muốn ghi chú ít ngọt cho đơn vừa đặt.','status'=>'new','created_at'=>now()]);
echo "Created isolated browser fixtures.\n";
