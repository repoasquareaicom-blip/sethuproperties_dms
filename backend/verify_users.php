<?php
$pdo = new PDO(
    'mysql:host=asquareai.com;port=3306;dbname=hivlhkhc_dms;charset=utf8mb4',
    'hivlhkhc_dms',
    'N_WXo_HOP8FSq]Pq'
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->query('SELECT id, name, email, role, status FROM users ORDER BY id');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode($row, JSON_UNESCAPED_SLASHES) . PHP_EOL;
}
