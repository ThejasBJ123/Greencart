<?php
require_once __DIR__ . '/../includes/init.php';
$users = $pdo->query("SELECT id, name, email, role FROM users")->fetchAll();
foreach ($users as $u) {
    echo "ID: {$u['id']} | Name: {$u['name']} | Email: {$u['email']} | Role: {$u['role']}\n";
}
