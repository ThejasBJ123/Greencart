<?php
require_once __DIR__ . '/includes/init.php';
$stmt = $pdo->query("DESC orders");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $columns);
