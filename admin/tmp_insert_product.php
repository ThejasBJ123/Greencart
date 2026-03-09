<?php
require_once __DIR__ . '/../includes/init.php';

// find seller id for user with role seller (use the first seller)
$stmt = $pdo->query("SELECT id, user_id FROM sellers LIMIT 1");
$s = $stmt->fetch();
if (!$s) { echo "No sellers\n"; exit(2); }
$sellerId = $s['id'];

$name = 'CLI Test Product ' . uniqid();
$slug = slugify($name);
$category_id = 1;
$price = 99.99;
$stock = 10;
$image = null;
$status = 'active';

$stmt = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, slug, description, price, stock, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$sellerId, $category_id, $name, $slug, 'Added via CLI test', $price, $stock, $image, $status]);

echo "Inserted product id: " . $pdo->lastInsertId() . "\n";
