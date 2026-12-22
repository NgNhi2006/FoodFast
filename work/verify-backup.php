<?php
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;dbname=foodfast_v2;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$result=['target'=>'foodfast_v2_restore_test','tables'=>[]];
foreach($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
 $digest=function($db)use($pdo,$table){$rows=$pdo->query("SELECT * FROM `$db`.`$table`")->fetchAll(PDO::FETCH_ASSOC);$encoded=array_map(fn($r)=>json_encode($r,JSON_UNESCAPED_UNICODE),$rows);sort($encoded);return ['count'=>count($rows),'hash'=>hash('sha256',implode("\n",$encoded))];};
 $a=$digest('foodfast_v2');$b=$digest('foodfast_v2_restore_test');$result['tables'][$table]=['rows'=>$b['count'],'match'=>$a===$b];
}
$result['all_match']=!in_array(false,array_column($result['tables'],'match'),true);file_put_contents(__DIR__.'/../docs/security-backup-verification.json',json_encode($result,JSON_PRETTY_PRINT));echo json_encode(['all_match'=>$result['all_match'],'tables'=>count($result['tables'])]);exit($result['all_match']?0:1);
