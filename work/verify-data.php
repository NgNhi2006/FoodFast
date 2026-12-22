<?php
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;dbname=foodfast_v2;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->prepare('DELETE FROM taikhoan WHERE tendangnhap = ?')->execute(['__ui_test']);
$baseline=json_decode(file_get_contents(__DIR__.'/../storage/app/migration/database-baseline.json'),true);
$result=[];
foreach($baseline as $table=>$expected){
 $rows=$pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
 $encoded=array_map(fn($r)=>json_encode($r,JSON_UNESCAPED_UNICODE),$rows);sort($encoded);
 $actual=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$encoded))];
 $result[$table]=['rows'=>$actual['count'],'exact_match'=>$actual===$expected];
}
file_put_contents(__DIR__.'/../storage/app/migration/database-verification.json',json_encode($result,JSON_PRETTY_PRINT));
echo json_encode($result,JSON_PRETTY_PRINT);
