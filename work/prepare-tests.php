<?php
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS foodfast_v2_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE foodfast_v2_test');
$tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if(!$tables){
 $pdo->exec(file_get_contents(__DIR__.'/../storage/app/migration/legacy.sql'));
 $pdo->exec('ALTER TABLE taikhoan MODIFY matkhau VARCHAR(255) NOT NULL');
 $pdo->exec('CREATE TABLE order_accounts (bill_id INT NOT NULL PRIMARY KEY,tendangnhap VARCHAR(50) NOT NULL)');
}
echo "Separate test database ready.\n";
