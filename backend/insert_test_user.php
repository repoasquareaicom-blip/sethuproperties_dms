<?php
require 'vendor/autoload.php';

$pdo = new PDO(
    'mysql:host=asquareai.com;port=3306;dbname=hivlhkhc_dms;charset=utf8mb4',
    'hivlhkhc_dms',
    'N_WXo_HOP8FSq]Pq'
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$hash = password_hash('venkat', PASSWORD_BCRYPT);
$stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())');
$stmt->execute(['venkat', 'venkat@example.com', $hash, 'member', 1]);

echo "Inserted user\n";
