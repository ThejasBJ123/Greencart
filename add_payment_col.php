<?php
require_once __DIR__ . '/includes/init.php';
try {
    $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) DEFAULT 'upi' AFTER total_amount");
    echo "Column payment_method added successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
