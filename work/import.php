<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS foodfast_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE foodfast_v2');
$pdo->exec(file_get_contents(__DIR__.'/../storage/app/migration/legacy.sql'));
$tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$baseline=[];
foreach($tables as $table){$rows=$pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);$encoded=array_map(fn($r)=>json_encode($r,JSON_UNESCAPED_UNICODE),$rows);sort($encoded);$baseline[$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$encoded))];}
file_put_contents(__DIR__.'/../storage/app/migration/database-baseline.json',json_encode($baseline,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$pdo->exec('ALTER TABLE taikhoan MODIFY matkhau VARCHAR(255) NOT NULL');
$pdo->exec('CREATE TABLE order_accounts (bill_id INT NOT NULL PRIMARY KEY, tendangnhap VARCHAR(50) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo json_encode(array_map(fn($v)=>$v['count'],$baseline),JSON_PRETTY_PRINT);
