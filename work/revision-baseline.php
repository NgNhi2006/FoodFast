<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=foodfast_v2;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$snapshot = [];
foreach (['bill','cart','lienhe','login','sanpham','sanpham1','sanpham_nhom','taikhoan','order_accounts'] as $table) {
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) unset($row['role']);
    unset($row);
    $encoded = array_map(fn($row) => json_encode($row, JSON_UNESCAPED_UNICODE), $rows);
    sort($encoded);
    $snapshot[$table] = ['count'=>count($rows), 'sha256'=>hash('sha256', implode("\n", $encoded))];
}
$path = __DIR__.'/../storage/app/migration/revision-baseline.json';
if (in_array('--verify', $argv)) {
    $before = json_decode(file_get_contents($path), true);
    $result = ['preserved'=>$before === $snapshot, 'tables'=>$snapshot];
    file_put_contents(__DIR__.'/../docs/data-verification.json', json_encode($result, JSON_PRETTY_PRINT));
    echo json_encode($result, JSON_PRETTY_PRINT);
    exit($result['preserved'] ? 0 : 1);
}
if (file_exists($path)) exit("Baseline already exists; refused overwrite.\n");
file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT));
echo "V2 business baseline saved (role excluded).\n";
