<?php
$pdo = new PDO(
    'mysql:host=asquareai.com;port=3306;dbname=hivlhkhc_dms;charset=utf8mb4',
    'hivlhkhc_dms',
    'N_WXo_HOP8FSq]Pq'
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$stmt = $pdo->query('SELECT id, name, email, role, status, password FROM users');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$rows) {
    echo "NO_ROWS\n";
} else {
    foreach ($rows as $row) {
        echo json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    }
}
