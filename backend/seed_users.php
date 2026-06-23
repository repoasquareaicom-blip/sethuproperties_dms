<?php
$pdo = new PDO(
    'mysql:host=asquareai.com;port=3306;dbname=hivlhkhc_dms;charset=utf8mb4',
    'hivlhkhc_dms',
    'N_WXo_HOP8FSq]Pq'
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$users = [
    ['superadmin', 'sa', 'super_admin'],
    ['venkat', 'venkat', 'member'],
    ['sakthi', 'sakthi', 'member'],
    ['ramesh', 'ramesh', 'member'],
];

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password, role, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
);

foreach ($users as [$name, $pass, $role]) {
    $email = $name . '@dms.local';
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $stmt->execute([$name, $email, $hash, $role, 1]);
    echo "created {$name} / {$email} / {$pass}\n";
}
