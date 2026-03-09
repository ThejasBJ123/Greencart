<?php
require_once __DIR__ . '/../includes/init.php';
$stmt = $pdo->prepare('SELECT password FROM users WHERE email = ?');
$stmt->execute(['admin@greencart.com']);
$h = $stmt->fetchColumn();
if (!$h) {
    echo "No admin user found\n";
    exit(2);
}
if (password_verify('admin123', $h)) {
    echo "OK\n";
    exit(0);
} else {
    echo "FAIL\n";
    exit(1);
}
